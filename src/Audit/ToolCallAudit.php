<?php

namespace Tapp\FilamentMcp\Audit;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * Writes one activity log entry per tool call when spatie/laravel-activitylog
 * is installed. Optionally forwards a minimal event to Tapp Portal when
 * PORTAL_MCP_AUDIT_URL and PORTAL_MCP_AUDIT_TOKEN are set. Tools add their own
 * details with McpAudit::with().
 */
class ToolCallAudit
{
    /** @var array<string, mixed> */
    private array $properties = [];

    private ?Carbon $startedAt = null;

    public function start(): void
    {
        $this->properties = [];
        $this->startedAt = now();
    }

    /**
     * @param  array<string, mixed>  $properties
     */
    public function with(array $properties): void
    {
        $this->properties = [...$this->properties, ...$properties];
    }

    public static function available(): bool
    {
        return function_exists('activity');
    }

    /**
     * Portal forwarding is independent of the local activity log: it runs when
     * both URL and token are non-empty, even if audit.enabled is false or
     * spatie/laravel-activitylog is not installed.
     */
    public static function portalConfigured(): bool
    {
        $url = config('filament-mcp.audit.portal.url');
        $token = config('filament-mcp.audit.portal.token');

        return is_string($url) && $url !== '' && is_string($token) && $token !== '';
    }

    /**
     * @param  array<string, mixed>  $properties
     */
    public function record(string $server, string $tool, string $outcome, array $properties = []): void
    {
        $extra = $this->properties;
        $this->properties = [];

        $finishedAt = now();
        $startedAt = $this->startedAt ?? $finishedAt;
        $this->startedAt = null;

        $user = Auth::user();
        $token = $user !== null && method_exists($user, 'currentAccessToken') ? $user->currentAccessToken() : null;

        if (config('filament-mcp.audit.enabled', true) && static::available()) {
            $logger = activity(config('filament-mcp.audit.log_name', 'mcp'));

            if ($user instanceof Model) {
                $logger->causedBy($user);
            }

            $facts = [
                'token_id' => $token instanceof Model ? $token->getKey() : null,
                'tool' => $tool,
                'server' => $server,
                'outcome' => $outcome,
            ];

            // What the call actually did wins over a tool's own details.
            $logger
                ->withProperties([...$facts, ...Arr::except([...$properties, ...$extra], array_keys($facts))])
                ->log($tool);
        }

        if (static::portalConfigured()) {
            $this->forwardToPortal($server, $tool, $outcome, $user, $token, $startedAt, $finishedAt);
        }
    }

    private function forwardToPortal(
        string $server,
        string $tool,
        string $outcome,
        mixed $user,
        mixed $token,
        Carbon $startedAt,
        Carbon $finishedAt,
    ): void {
        $app = config('filament-mcp.audit.portal.app');
        $actorName = $this->actorName($user, $token);
        $durationMs = max(0, (int) $startedAt->diffInMilliseconds($finishedAt));

        /** @var array{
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
         * } $payload */
        $payload = array_filter([
            'event_id' => (string) Str::uuid(),
            'app' => is_string($app) && $app !== '' ? $app : null,
            'tool' => $tool,
            'server' => $server,
            'outcome' => $outcome,
            'success' => in_array($outcome, ['ok', 'streamed'], true),
            'actor_name' => $actorName,
            'started_at' => $startedAt->toIso8601String(),
            'finished_at' => $finishedAt->toIso8601String(),
            'duration_ms' => $durationMs,
            'occurred_at' => $finishedAt->toIso8601String(),
        ], fn (mixed $value): bool => $value !== null);

        ForwardMcpAuditToPortal::dispatch($payload);
    }

    /**
     * Prefer the token name; fall back to the user display name. Never include
     * emails or other identifiers beyond that label.
     */
    private function actorName(mixed $user, mixed $token): ?string
    {
        if ($token instanceof Model) {
            $name = $token->getAttribute('name');

            if (is_string($name) && $name !== '') {
                return $name;
            }
        }

        if ($user instanceof Model) {
            $name = $user->getAttribute('name');

            if (is_string($name) && $name !== '') {
                return $name;
            }
        }

        return null;
    }
}
