<?php

namespace Tapp\FilamentMcp\Audit;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

/**
 * Posts one MCP tool-call audit event to Tapp Portal. Retries a few times with
 * backoff, then logs and drops. Never logs the ingest token.
 *
 * @phpstan-type PortalAuditPayload array{
 *     event_id: string,
 *     tool: string,
 *     outcome: string,
 *     success: bool,
 *     app?: string|null,
 *     server?: string|null,
 *     actor_name?: string|null,
 *     started_at?: string|null,
 *     finished_at?: string|null,
 *     duration_ms?: int|null,
 *     occurred_at?: string|null
 * }
 */
class ForwardMcpAuditToPortal implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;

    public int $tries = 3;

    /**
     * @param  PortalAuditPayload  $payload
     */
    public function __construct(
        public readonly array $payload,
    ) {}

    /**
     * @return list<int>
     */
    public function backoff(): array
    {
        $backoff = config('filament-mcp.audit.portal.retry_backoff', [1, 5, 15]);

        if (! is_array($backoff) || $backoff === []) {
            return [1, 5, 15];
        }

        return array_values(array_map(intval(...), $backoff));
    }

    public function handle(): void
    {
        if (! ToolCallAudit::portalConfigured()) {
            return;
        }

        try {
            $this->send();
        } catch (Throwable $exception) {
            if ($this->attempts() < $this->tries) {
                throw $exception;
            }

            $this->logFailure($exception);
        }
    }

    public function failed(?Throwable $exception): void
    {
        $this->logFailure($exception);
    }

    protected function send(): void
    {
        /** @var string $url */
        $url = config('filament-mcp.audit.portal.url');
        /** @var string $token */
        $token = config('filament-mcp.audit.portal.token');
        $timeout = max(1, (int) config('filament-mcp.audit.portal.timeout', 3));

        $response = Http::withHeaders([
            'X-Portal-Mcp-Token' => $token,
            'Accept' => 'application/json',
        ])
            ->timeout($timeout)
            ->connectTimeout($timeout)
            ->asJson()
            ->post($url, $this->payload);

        if ($response->successful()) {
            return;
        }

        throw new RuntimeException('Portal MCP audit ingest failed with HTTP '.$response->status().'.');
    }

    protected function logFailure(?Throwable $exception): void
    {
        Log::warning('MCP audit event was not forwarded to Portal.', [
            'event_id' => $this->payload['event_id'],
            'tool' => $this->payload['tool'],
            'message' => $exception?->getMessage(),
        ]);
    }
}
