<?php

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Tapp\FilamentMcp\Audit\ForwardMcpAuditToPortal;

beforeEach(function () {
    skipWithoutSanctum();

    config()->set('filament-mcp.audit.portal.retry_backoff', [0, 0, 0]);
});

it('does not contact Portal or dispatch a job when env is unset', function () {
    config()->set('filament-mcp.audit.portal.url', null);
    config()->set('filament-mcp.audit.portal.token', null);

    Http::fake();
    Queue::fake();

    $token = $this->makeUser()->createToken('agent', ['list_reports'])->plainTextToken;

    callTool('/mcp/reports', 'list_reports', [], $token)->assertJsonPath('result.isError', false);

    Queue::assertNothingPushed();
    Http::assertNothingSent();
});

it('does not contact Portal when only the URL is set', function () {
    config()->set('filament-mcp.audit.portal.url', 'https://portal.test/api/mcp-audit-events');
    config()->set('filament-mcp.audit.portal.token', null);

    Http::fake();
    Queue::fake();

    $token = $this->makeUser()->createToken('agent', ['list_reports'])->plainTextToken;

    callTool('/mcp/reports', 'list_reports', [], $token)->assertJsonPath('result.isError', false);

    Queue::assertNothingPushed();
    Http::assertNothingSent();
});

it('forwards a minimal payload with the Portal token header', function () {
    config()->set('filament-mcp.audit.portal.url', 'https://portal.test/api/mcp-audit-events');
    config()->set('filament-mcp.audit.portal.token', 'site-ingest-token');
    config()->set('filament-mcp.audit.portal.app', 'Metric');
    config()->set('filament-mcp.audit.portal.timeout', 2);

    Http::fake([
        'https://portal.test/api/mcp-audit-events' => Http::response(['created' => true], 201),
    ]);

    $user = $this->makeUser();
    $token = $user->createToken('ops-bot', ['list_reports']);

    callTool('/mcp/reports', 'list_reports', [], $token->plainTextToken)
        ->assertJsonPath('result.isError', false);

    Http::assertSent(function (Request $request) {
        expect($request->url())->toBe('https://portal.test/api/mcp-audit-events')
            ->and($request->hasHeader('X-Portal-Mcp-Token', 'site-ingest-token'))->toBeTrue()
            ->and($request['tool'])->toBe('list_reports')
            ->and($request['server'])->toBe('Reports Admin')
            ->and($request['outcome'])->toBe('ok')
            ->and($request['success'])->toBeTrue()
            ->and($request['app'])->toBe('Metric')
            ->and($request['actor_name'])->toBe('ops-bot')
            ->and($request['event_id'])->toBeString()->not->toBeEmpty()
            ->and($request['started_at'])->toBeString()
            ->and($request['finished_at'])->toBeString()
            ->and($request['occurred_at'])->toBeString()
            ->and($request['duration_ms'])->toBeInt()->toBeGreaterThanOrEqual(0)
            ->and($request->data())->not->toHaveKey('token_id')
            ->and($request->data())->not->toHaveKey('result_count')
            ->and($request->data())->not->toHaveKeys(['request', 'response', 'arguments', 'email']);

        return true;
    });
});

it('still completes the tool call when Portal is unreachable', function () {
    config()->set('filament-mcp.audit.portal.url', 'https://portal.test/api/mcp-audit-events');
    config()->set('filament-mcp.audit.portal.token', 'site-ingest-token');

    Queue::fake();

    $token = $this->makeUser()->createToken('agent', ['list_reports'])->plainTextToken;

    callTool('/mcp/reports', 'list_reports', [], $token)->assertJsonPath('result.isError', false);

    Queue::assertPushed(ForwardMcpAuditToPortal::class);
});

it('logs and drops after Portal keeps failing without throwing', function () {
    config()->set('filament-mcp.audit.portal.url', 'https://portal.test/api/mcp-audit-events');
    config()->set('filament-mcp.audit.portal.token', 'site-ingest-token');

    Http::fake([
        'https://portal.test/api/mcp-audit-events' => Http::response('down', 503),
    ]);

    Log::spy();

    $job = new ForwardMcpAuditToPortal([
        'event_id' => 'evt-drop-1',
        'tool' => 'list_reports',
        'outcome' => 'ok',
        'success' => true,
    ]);
    $job->tries = 1;

    $job->handle();

    Log::shouldHaveReceived('warning')->once()->withArgs(function (string $message, array $context): bool {
        return $message === 'MCP audit event was not forwarded to Portal.'
            && ($context['event_id'] ?? null) === 'evt-drop-1'
            && ($context['tool'] ?? null) === 'list_reports'
            && ! array_key_exists('token', $context)
            && ! str_contains(json_encode($context) ?: '', 'site-ingest-token');
    });
});

it('reuses the same event_id across Portal retries', function () {
    config()->set('filament-mcp.audit.portal.url', 'https://portal.test/api/mcp-audit-events');
    config()->set('filament-mcp.audit.portal.token', 'site-ingest-token');

    Http::fake([
        'https://portal.test/api/mcp-audit-events' => Http::response('retry', 500),
    ]);

    $job = new ForwardMcpAuditToPortal([
        'event_id' => 'stable-event-42',
        'tool' => 'list_reports',
        'server' => 'Reports Admin',
        'outcome' => 'ok',
        'success' => true,
    ]);
    $job->tries = 1;

    $job->handle();
    $job->handle();

    $eventIds = collect(Http::recorded())
        ->map(fn (array $pair): mixed => $pair[0]['event_id'])
        ->all();

    expect($eventIds)->toHaveCount(2)
        ->and(array_unique($eventIds))->toBe(['stable-event-42']);
});

it('forwards even when the local audit log is disabled', function () {
    config()->set('filament-mcp.audit.enabled', false);
    config()->set('filament-mcp.audit.portal.url', 'https://portal.test/api/mcp-audit-events');
    config()->set('filament-mcp.audit.portal.token', 'site-ingest-token');

    Http::fake([
        'https://portal.test/api/mcp-audit-events' => Http::response(['created' => true], 201),
    ]);

    $token = $this->makeUser()->createToken('agent', ['list_reports'])->plainTextToken;

    callTool('/mcp/reports', 'list_reports', [], $token)->assertJsonPath('result.isError', false);

    Http::assertSentCount(1);
});
