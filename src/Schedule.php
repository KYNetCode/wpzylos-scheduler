<?php

declare(strict_types=1);

namespace WPZylos\Framework\Scheduler;

/**
 * Central task scheduler — registers and manages scheduled tasks.
 *
 * @package WPZylos\Framework\Scheduler
 */
class Schedule
{
    /**
     * @var ScheduledTask[] Registered tasks
     */
    private array $tasks = [];

    /**
     * Schedule a callable task.
     *
     * @param callable $callback The callback to execute
     *
     * @return ScheduledTask
     */
    public function call(callable $callback): ScheduledTask
    {
        $task = new ScheduledTask($callback, 'callback');
        $this->tasks[] = $task;

        return $task;
    }

    /**
     * Schedule a WP-CLI command.
     *
     * @param string $command The WP-CLI command to run
     *
     * @return ScheduledTask
     */
    public function command(string $command): ScheduledTask
    {
        $task = new ScheduledTask($command, 'command');
        $this->tasks[] = $task;

        return $task;
    }

    /**
     * Schedule a queue job class.
     *
     * @param string $jobClass Fully qualified job class name
     *
     * @return ScheduledTask
     */
    public function job(string $jobClass): ScheduledTask
    {
        $task = new ScheduledTask($jobClass, 'job');
        $this->tasks[] = $task;

        return $task;
    }

    /**
     * Get all registered tasks.
     *
     * @return ScheduledTask[]
     */
    public function getTasks(): array
    {
        return $this->tasks;
    }

    /**
     * Get all tasks that are due to run.
     *
     * @return ScheduledTask[]
     */
    public function getDueTasks(): array
    {
        return array_filter($this->tasks, fn(ScheduledTask $task) => $task->isDue());
    }

    /**
     * Run all due tasks.
     *
     * @return int Number of tasks executed
     */
    public function run(): int
    {
        $executed = 0;

        foreach ($this->getDueTasks() as $task) {
            try {
                if ($task->run()) {
                    $executed++;
                }
            } catch (\Throwable $e) {
                // Fire error action for logging
                if (function_exists('do_action')) {
                    do_action('wpzylos_scheduler_task_failed', $task, $e);
                }
            }
        }

        return $executed;
    }

    /**
     * Check if any tasks are registered.
     *
     * @return bool
     */
    public function hasTasks(): bool
    {
        return !empty($this->tasks);
    }
}
