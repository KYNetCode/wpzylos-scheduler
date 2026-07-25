<?php

defined('ABSPATH') || exit;

declare(strict_types=1);

namespace WPZylos\Framework\Scheduler\Tests\Unit;

use PHPUnit\Framework\TestCase;
use WPZylos\Framework\Scheduler\Schedule;
use WPZylos\Framework\Scheduler\ScheduledTask;

/**
 * Tests for the Schedule class.
 */
class ScheduleTest extends TestCase
{
    private Schedule $schedule;

    protected function setUp(): void
    {
        parent::setUp();
        $this->schedule = new Schedule();
        $GLOBALS['wp_transients'] = [];
        $GLOBALS['fired_actions'] = [];
    }

    public function testCallReturnsScheduledTask(): void
    {
        $task = $this->schedule->call(function () {
            return true;
        });

        $this->assertInstanceOf(ScheduledTask::class, $task);
    }

    public function testCommandReturnsScheduledTask(): void
    {
        $task = $this->schedule->command('cache flush');

        $this->assertInstanceOf(ScheduledTask::class, $task);
    }

    public function testJobReturnsScheduledTask(): void
    {
        $task = $this->schedule->job('App\\Jobs\\ProcessOrders');

        $this->assertInstanceOf(ScheduledTask::class, $task);
    }

    public function testGetTasksReturnsAllRegisteredTasks(): void
    {
        $this->schedule->call(function () {})->name('task-1');
        $this->schedule->call(function () {})->name('task-2');
        $this->schedule->call(function () {})->name('task-3');

        $tasks = $this->schedule->getTasks();

        $this->assertCount(3, $tasks);
    }

    public function testHasTasksReturnsFalseWhenEmpty(): void
    {
        $this->assertFalse($this->schedule->hasTasks());
    }

    public function testHasTasksReturnsTrueWithTasks(): void
    {
        $this->schedule->call(function () {});

        $this->assertTrue($this->schedule->hasTasks());
    }

    public function testRunExecutesDueTasks(): void
    {
        $executed = false;

        $this->schedule->call(function () use (&$executed) {
            $executed = true;
        })->everyMinute()->name('test-run');

        $count = $this->schedule->run();

        $this->assertTrue($executed);
        $this->assertSame(1, $count);
    }

    public function testRunCountsMultipleDueTasks(): void
    {
        $count1 = 0;
        $count2 = 0;

        $this->schedule->call(function () use (&$count1) {
            $count1++;
        })->everyMinute()->name('counter-1');

        $this->schedule->call(function () use (&$count2) {
            $count2++;
        })->everyMinute()->name('counter-2');

        $executed = $this->schedule->run();

        $this->assertSame(2, $executed);
        $this->assertSame(1, $count1);
        $this->assertSame(1, $count2);
    }

    public function testRunHandlesTaskFailuresGracefully(): void
    {
        $this->schedule->call(function () {
            throw new \RuntimeException('Task failed');
        })->everyMinute()->name('failing-task');

        $this->schedule->call(function () {
            // This should still run
        })->everyMinute()->name('passing-task');

        $count = $this->schedule->run();

        // The passing task still executes despite the failing task
        $this->assertSame(1, $count);
        // The failure action was fired
        $this->assertArrayHasKey('wpzylos_scheduler_task_failed', $GLOBALS['fired_actions']);
    }
}
