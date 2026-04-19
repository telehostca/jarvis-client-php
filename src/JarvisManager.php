<?php

namespace TeleHost\Jarvis;

use Closure;
use Throwable;
use Illuminate\Support\Carbon;

/**
 * Collects metrics, alerts, and custom data from the host application
 * and produces the standardized Jarvis health payload.
 *
 * Each metric is a Closure that returns a scalar or array. Failures in
 * one metric do NOT fail the whole response — they're isolated and reported
 * as {"error": "..."} in the output.
 */
class JarvisManager
{
    /** @var array<string, Closure> */
    protected array $metrics;

    /** @var array<string, Closure> */
    protected array $alerts;

    /** @var array<string, Closure> */
    protected array $custom;

    protected ?string $appName = null;

    /**
     * @param array<string, Closure> $metrics
     * @param array<string, Closure> $alerts
     * @param array<string, Closure> $custom
     */
    public function __construct(array $metrics = [], array $alerts = [], array $custom = [])
    {
        $this->metrics = $metrics;
        $this->alerts = $alerts;
        $this->custom = $custom;
    }

    /**
     * Register a single metric. Useful for dynamic registration from service providers.
     */
    public function metric(string $name, Closure $fn): static
    {
        $this->metrics[$name] = $fn;
        return $this;
    }

    /**
     * Register an alert producer. Returns severity/message, not a metric value.
     */
    public function alert(string $name, Closure $fn): static
    {
        $this->alerts[$name] = $fn;
        return $this;
    }

    /**
     * Register a custom field — anything that doesn't fit in metrics.
     */
    public function custom(string $name, Closure $fn): static
    {
        $this->custom[$name] = $fn;
        return $this;
    }

    public function setAppName(string $name): static
    {
        $this->appName = $name;
        return $this;
    }

    /**
     * Build the full Jarvis health payload.
     *
     * @return array<string, mixed>
     */
    public function buildPayload(): array
    {
        $metrics = $this->resolveAll($this->metrics);
        $alerts = $this->resolveAlerts();
        $custom = $this->resolveAll($this->custom);

        $hasCriticalAlert = collect($alerts)->contains(
            fn ($a) => is_array($a) && ($a['severity'] ?? '') === 'critical'
        );

        return [
            'app' => $this->appName ?? config('app.name', 'Unknown'),
            'version' => config('jarvis.app_version', '1.0'),
            'timestamp' => Carbon::now()->toIso8601String(),
            'status' => $hasCriticalAlert ? 'degraded' : 'healthy',
            'metrics' => $metrics,
            'alerts' => $alerts,
            'custom' => $custom,
        ];
    }

    /**
     * Resolve every registered closure, isolating errors.
     *
     * @param array<string, Closure> $bag
     * @return array<string, mixed>
     */
    protected function resolveAll(array $bag): array
    {
        $out = [];
        foreach ($bag as $key => $fn) {
            try {
                $value = $fn();
                $out[$key] = $value;
            } catch (Throwable $e) {
                $out[$key] = ['error' => $this->truncate($e->getMessage())];
            }
        }
        return $out;
    }

    /**
     * Alerts have a specific shape: each closure returns null (no alert)
     * or ['severity' => 'info|warning|critical', 'message' => '...'].
     *
     * @return array<int, array{severity: string, message: string}>
     */
    protected function resolveAlerts(): array
    {
        $out = [];
        foreach ($this->alerts as $key => $fn) {
            try {
                $result = $fn();
                if (is_array($result) && isset($result['severity'], $result['message'])) {
                    $out[] = [
                        'severity' => $result['severity'],
                        'message' => (string) $result['message'],
                    ];
                }
            } catch (Throwable $e) {
                $out[] = [
                    'severity' => 'warning',
                    'message' => "Alert '{$key}' failed to evaluate: " . $this->truncate($e->getMessage()),
                ];
            }
        }
        return $out;
    }

    protected function truncate(string $s, int $max = 200): string
    {
        return mb_strlen($s) > $max ? mb_substr($s, 0, $max) . '…' : $s;
    }
}
