<?php

namespace TeleHost\Jarvis\Tests;

use PHPUnit\Framework\TestCase;
use TeleHost\Jarvis\JarvisManager;

class JarvisManagerTest extends TestCase
{
    public function test_builds_payload_with_metrics(): void
    {
        $manager = new JarvisManager(
            metrics: [
                'users' => fn () => 42,
                'revenue' => fn () => 1234.56,
            ]
        );
        $manager->setAppName('TestApp');

        $payload = $manager->buildPayload();

        $this->assertEquals('TestApp', $payload['app']);
        $this->assertEquals('healthy', $payload['status']);
        $this->assertEquals(42, $payload['metrics']['users']);
        $this->assertEquals(1234.56, $payload['metrics']['revenue']);
        $this->assertEmpty($payload['alerts']);
    }

    public function test_isolates_failing_metric(): void
    {
        $manager = new JarvisManager(
            metrics: [
                'ok' => fn () => 'good',
                'fails' => fn () => throw new \RuntimeException('boom'),
            ]
        );

        $payload = $manager->buildPayload();

        $this->assertEquals('good', $payload['metrics']['ok']);
        $this->assertIsArray($payload['metrics']['fails']);
        $this->assertArrayHasKey('error', $payload['metrics']['fails']);
    }

    public function test_critical_alert_marks_status_degraded(): void
    {
        $manager = new JarvisManager(
            alerts: [
                'disk' => fn () => ['severity' => 'critical', 'message' => 'Disk full'],
            ]
        );

        $payload = $manager->buildPayload();

        $this->assertEquals('degraded', $payload['status']);
        $this->assertCount(1, $payload['alerts']);
        $this->assertEquals('critical', $payload['alerts'][0]['severity']);
    }

    public function test_null_alert_is_skipped(): void
    {
        $manager = new JarvisManager(
            alerts: [
                'no_problem' => fn () => null,
            ]
        );

        $payload = $manager->buildPayload();

        $this->assertEmpty($payload['alerts']);
    }

    public function test_fluent_registration(): void
    {
        $manager = new JarvisManager();
        $manager
            ->metric('foo', fn () => 'bar')
            ->alert('warn', fn () => ['severity' => 'warning', 'message' => 'test'])
            ->custom('meta', fn () => ['version' => '1.0']);

        $payload = $manager->buildPayload();

        $this->assertEquals('bar', $payload['metrics']['foo']);
        $this->assertCount(1, $payload['alerts']);
        $this->assertEquals(['version' => '1.0'], $payload['custom']['meta']);
    }

    public function test_status_down_when_all_metrics_fail(): void
    {
        $manager = new JarvisManager(
            metrics: [
                'a' => fn () => throw new \RuntimeException('boom 1'),
                'b' => fn () => throw new \RuntimeException('boom 2'),
            ]
        );

        $payload = $manager->buildPayload();

        $this->assertEquals('down', $payload['status']);
    }

    public function test_status_not_down_when_only_some_metrics_fail(): void
    {
        $manager = new JarvisManager(
            metrics: [
                'ok' => fn () => 42,
                'fails' => fn () => throw new \RuntimeException('partial'),
            ]
        );

        $payload = $manager->buildPayload();

        $this->assertEquals('healthy', $payload['status']);
    }

    public function test_status_healthy_when_no_metrics_defined(): void
    {
        $manager = new JarvisManager();

        $payload = $manager->buildPayload();

        $this->assertEquals('healthy', $payload['status']);
    }

    public function test_down_takes_priority_over_critical_alert(): void
    {
        $manager = new JarvisManager(
            metrics: [
                'a' => fn () => throw new \RuntimeException('all dead'),
            ],
            alerts: [
                'crit' => fn () => ['severity' => 'critical', 'message' => 'fire'],
            ]
        );

        $payload = $manager->buildPayload();

        $this->assertEquals('down', $payload['status']);
    }
}
