<?php

defined('ABSPATH') || exit;

declare(strict_types=1);

namespace WPZylos\Framework\Scheduler\Tests\Unit;

use PHPUnit\Framework\TestCase;
use WPZylos\Framework\Scheduler\ScheduledTask;

/**
 * Tests for the ScheduledTask class (frequencies, constraints, locks).
 */
class ScheduledTaskTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $GLOBALS['wp_transients'] = [];
    }

    public function testNameSetsTaskName(): void
    {
        $task = new ScheduledTask(function () {}, 'callback');
        $task->name('my-task');

        $this->assertSame('my-task', $task->getName());
    }

    public function testGetTypeReturnsCorrectType(): void
    {
        $callbackTask = new ScheduledTask(function () {}, 'callback');
        $commandTask = new ScheduledTask('cache flush', 'command');
        $jobTask = new ScheduledTask('App\\Jobs\\MyJob', 'job');

        $this->assertSame('callback', $callbackTask->getType());
        $this->assertSame('command', $commandTask->getType());
        $this->assertSame('job', $jobTask->getType());
    }

    public function testEveryMinuteSetsCorrectInterval(): void
    {
        $task = new ScheduledTask(function () {}, 'callback');
        $result = $task->everyMinute();

        $this->assertSame(60, $task->getIntervalSeconds());
        $this->assertSame($task, $result); // Fluent interface
    }

    public function testEveryFiveMinutesSetsCorrectInterval(): void
    {
        $task = new ScheduledTask(function () {}, 'callback');
        $task->everyFiveMinutes();

        $this->assertSame(300, $task->getIntervalSeconds());
    }

    public function testEveryTenMinutesSetsCorrectInterval(): void
    {
        $task = new ScheduledTask(function () {}, 'callback');
        $task->everyTenMinutes();

        $this->assertSame(600, $task->getIntervalSeconds());
    }

    public function testEveryFifteenMinutesSetsCorrectInterval(): void
    {
        $task = new ScheduledTask(function () {}, 'callback');
        $task->everyFifteenMinutes();

        $this->assertSame(900, $task->getIntervalSeconds());
    }

    public function testEveryThirtyMinutesSetsCorrectInterval(): void
    {
        $task = new ScheduledTask(function () {}, 'callback');
        $task->everyThirtyMinutes();

        $this->assertSame(1800, $task->getIntervalSeconds());
    }

    public function testHourlySetsCorrectInterval(): void
    {
        $task = new ScheduledTask(function () {}, 'callback');
        $task->hourly();

        $this->assertSame(3600, $task->getIntervalSeconds());
    }

    public function testDailySetsCorrectInterval(): void
    {
        $task = new ScheduledTask(function () {}, 'callback');
        $task->daily();

        $this->assertSame(86400, $task->getIntervalSeconds());
    }

    public function testWeeklySetsCorrectInterval(): void
    {
        $task = new ScheduledTask(function () {}, 'callback');
        $task->weekly();

        $this->assertSame(604800, $task->getIntervalSeconds());
    }

    public function testMonthlySetsCorrectInterval(): void
    {
        $task = new ScheduledTask(function () {}, 'callback');
        $task->monthly();

        $this->assertSame(2592000, $task->getIntervalSeconds());
    }

    public function testFluentChainingWorks(): void
    {
        $task = new ScheduledTask(function () {}, 'callback');

        $result = $task
            ->everyFiveMinutes()
            ->name('chained-task')
            ->withoutOverlapping();

        $this->assertSame($task, $result);
        $this->assertSame('chained-task', $task->getName());
        $this->assertSame(300, $task->getIntervalSeconds());
    }

    public function testCallbackTaskRunsSuccessfully(): void
    {
        $executed = false;

        $task = new ScheduledTask(function () use (&$executed) {
            $executed = true;
        }, 'callback');

        $task->everyMinute()->name('run-test');
        $task->run();

        $this->assertTrue($executed);
    }

    public function testWithoutOverlappingPreventsDoubleExecution(): void
    {
        $counter = 0;

        $task = new ScheduledTask(function () use (&$counter) {
            $counter++;
        }, 'callback');

        $task->everyMinute()->name('overlap-test')->withoutOverlapping();

        // Simulate an active lock
        $lockKey = 'scheduler_lock_' . md5('overlap-test');
        $GLOBALS['wp_transients'][$lockKey] = time();

        $task->run();

        // Task should not have run because of the lock
        $this->assertSame(0, $counter);
    }

    public function testWithoutOverlappingAllowsExecutionWhenNoLock(): void
    {
        $counter = 0;

        $task = new ScheduledTask(function () use (&$counter) {
            $counter++;
        }, 'callback');

        $task->everyMinute()->name('no-lock-test')->withoutOverlapping();
        $task->run();

        $this->assertSame(1, $counter);
    }

    public function testWhenCallbackPreventsExecution(): void
    {
        $task = new ScheduledTask(function () {}, 'callback');
        $task->everyMinute()->when(fn() => false)->name('when-false');

        $this->assertFalse($task->isDue());
    }

    public function testWhenCallbackAllowsExecution(): void
    {
        $task = new ScheduledTask(function () {}, 'callback');
        $task->everyMinute()->when(fn() => true)->name('when-true');

        $this->assertTrue($task->isDue());
    }

    public function testSkipCallbackPreventsExecution(): void
    {
        $task = new ScheduledTask(function () {}, 'callback');
        $task->everyMinute()->skip(fn() => true)->name('skip-true');

        $this->assertFalse($task->isDue());
    }

    public function testSkipCallbackAllowsExecution(): void
    {
        $task = new ScheduledTask(function () {}, 'callback');
        $task->everyMinute()->skip(fn() => false)->name('skip-false');

        $this->assertTrue($task->isDue());
    }

    public function testDefaultIntervalIsHourly(): void
    {
        $task = new ScheduledTask(function () {}, 'callback');

        $this->assertSame(3600, $task->getIntervalSeconds());
    }
}
