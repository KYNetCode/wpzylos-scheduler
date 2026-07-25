<?php

declare(strict_types=1);

namespace WPZylos\Framework\Scheduler;

/**
 * A single scheduled task with frequency and constraint configuration.
 *
 * @package WPZylos\Framework\Scheduler
 */
class ScheduledTask
{
    use Frequencies;
    use ManagesLocks;

    /**
     * The task callback, command, or job class.
     */
    private mixed $callback;

    /**
     * Task type: 'callback', 'command', or 'job'.
     */
    private string $type;

    /**
     * Unique task name.
     */
    private ?string $taskName = null;

    /**
     * Conditional callback — task only runs if this returns true.
     *
     * @var callable|null
     */
    private $whenCallback = null;

    /**
     * Skip callback — task skips if this returns true.
     *
     * @var callable|null
     */
    private $skipCallback = null;

    /**
     * Time range start (HH:MM).
     */
    private ?string $betweenStart = null;

    /**
     * Time range end (HH:MM).
     */
    private ?string $betweenEnd = null;

    /**
     * Only run on one server (multisite).
     */
    private bool $singleServer = false;

    /**
     * Create a scheduled task.
     *
     * @param mixed $callback The callback/command/job
     * @param string $type Task type
     */
    public function __construct(mixed $callback, string $type = 'callback')
    {
        $this->callback = $callback;
        $this->type = $type;
    }

    /**
     * Set a unique name for this task.
     *
     * @param string $name Task name
     *
     * @return static
     */
    public function name(string $name): static
    {
        $this->taskName = $name;

        return $this;
    }

    /**
     * Only run the task when the callback returns true.
     *
     * @param callable $callback Condition callback
     *
     * @return static
     */
    public function when(callable $callback): static
    {
        $this->whenCallback = $callback;

        return $this;
    }

    /**
     * Skip the task when the callback returns true.
     *
     * @param callable $callback Skip callback
     *
     * @return static
     */
    public function skip(callable $callback): static
    {
        $this->skipCallback = $callback;

        return $this;
    }

    /**
     * Only run between specific times.
     *
     * @param string $start Start time (HH:MM)
     * @param string $end End time (HH:MM)
     *
     * @return static
     */
    public function between(string $start, string $end): static
    {
        $this->betweenStart = $this->validateTime($start);
        $this->betweenEnd = $this->validateTime($end);

        return $this;
    }

    /**
     * Only run on one server in a multisite setup.
     *
     * @return static
     */
    public function onOneServer(): static
    {
        $this->singleServer = true;

        return $this;
    }

    /**
     * Check if this task is due to run now.
     *
     * @return bool
     */
    public function isDue(): bool
    {
        $now = (int) current_time('timestamp');

        if ($this->wasExecutedForSlot($now)) {
            return false;
        }

        if (
            $this->intervalSeconds < 86400
            && $this->atMinute === null
            && ($now % $this->intervalSeconds) >= 60
        ) {
            return false;
        }

        // Check time constraints
        if ($this->atTime) {
            [$hour, $minute] = array_map('intval', explode(':', $this->atTime));
            $currentHour = (int) date('G', $now);
            $currentMinute = (int) date('i', $now);

            if ($this->intervalSeconds >= 86400) {
                // Daily+ tasks: must match exact hour:minute
                if ($currentHour !== $hour || $currentMinute !== $minute) {
                    return false;
                }
            }
        }

        // Check minute constraint (hourlyAt)
        if ($this->atMinute !== null) {
            $currentMinute = (int) date('i', $now);
            if ($currentMinute !== $this->atMinute) {
                return false;
            }
        }

        // Check day of week
        if ($this->dayOfWeek !== null) {
            $currentDay = (int) date('w', $now);
            if ($currentDay !== $this->dayOfWeek) {
                return false;
            }
        }

        // Check day of month
        if ($this->dayOfMonth !== null) {
            $currentDay = (int) date('j', $now);
            if ($currentDay !== $this->dayOfMonth) {
                return false;
            }
        }

        // Check between constraint
        if ($this->betweenStart !== null && $this->betweenEnd !== null) {
            $currentTime = date('H:i', $now);
            $overnight = $this->betweenStart > $this->betweenEnd;
            $outside = $overnight
                ? ($currentTime < $this->betweenStart && $currentTime > $this->betweenEnd)
                : ($currentTime < $this->betweenStart || $currentTime > $this->betweenEnd);

            if ($outside) {
                return false;
            }
        }

        // Check when/skip callbacks
        if ($this->whenCallback && !($this->whenCallback)()) {
            return false;
        }

        if ($this->skipCallback && ($this->skipCallback)()) {
            return false;
        }

        return true;
    }

    /**
     * Execute the task.
     *
     * @return bool True when the task body was executed
     */
    public function run(): bool
    {
        if ($this->wasExecutedForSlot((int) current_time('timestamp'))) {
            return false;
        }

        $lockKey = $this->getLockKey();

        // Check overlap lock
        if ($this->preventOverlap && !$this->acquireLock($lockKey)) {
            return false;
        }

        // Single server check
        if ($this->singleServer && is_multisite()) {
            $serverLock = 'server_' . $lockKey . '_' . $this->currentSlot();
            if (!$this->acquireLock($serverLock, $this->slotLockSeconds())) {
                if ($this->preventOverlap) {
                    $this->releaseLock($lockKey);
                }

                return false;
            }
        }

        try {
            match ($this->type) {
                'callback' => ($this->callback)(),
                'command' => $this->runCommand(),
                'job' => $this->runJob(),
                default => throw new \LogicException('Unsupported scheduled task type.'),
            };
            $this->markExecutedForSlot();

            return true;
        } finally {
            if ($this->preventOverlap) {
                $this->releaseLock($lockKey);
            }
        }
    }

    /**
     * Run a WP-CLI command.
     *
     * @return void
     */
    private function runCommand(): void
    {
        if (defined('WP_CLI') && WP_CLI && class_exists('WP_CLI')) {
            \WP_CLI::runcommand($this->callback, ['launch' => false]);
        }
    }

    /**
     * Dispatch a queue job.
     *
     * @return void
     */
    private function runJob(): void
    {
        $jobClass = $this->callback;

        if (class_exists($jobClass)) {
            $job = new $jobClass();

            // If queue is available, dispatch through it
            if (function_exists('apply_filters')) {
                $dispatched = apply_filters('wpzylos_dispatch_job', false, $job);
                if (!$dispatched && method_exists($job, 'handle')) {
                    // Fallback: run synchronously
                    $job->handle();
                }
            }
        }
    }

    /**
     * Get a unique lock key for this task.
     *
     * @return string
     */
    private function getLockKey(): string
    {
        if ($this->taskName) {
            return $this->taskName;
        }

        if ($this->type === 'callback') {
            return 'task_' . $this->callbackFingerprint();
        }

        return 'task_' . md5((string) $this->callback);
    }

    /**
     * Get the task name.
     *
     * @return string
     */
    public function getName(): string
    {
        return $this->taskName ?? $this->getLockKey();
    }

    /**
     * Get the task type.
     *
     * @return string
     */
    public function getType(): string
    {
        return $this->type;
    }

    private function callbackFingerprint(): string
    {
        if ($this->callback instanceof \Closure) {
            $reflection = new \ReflectionFunction($this->callback);

            return md5(implode(':', [
                (string) $reflection->getFileName(),
                (string) $reflection->getStartLine(),
                (string) $reflection->getEndLine(),
            ]));
        }

        if (is_array($this->callback)) {
            $owner = is_object($this->callback[0])
                ? get_class($this->callback[0])
                : (string) $this->callback[0];

            return md5($owner . '::' . (string) $this->callback[1]);
        }

        if (is_object($this->callback)) {
            return md5(get_class($this->callback));
        }

        return md5((string) $this->callback);
    }

    private function currentSlot(?int $timestamp = null): string
    {
        $timestamp ??= (int) current_time('timestamp');

        if ($this->intervalSeconds >= 2592000) {
            return date('Y-m', $timestamp);
        }
        if ($this->intervalSeconds >= 604800) {
            return date('o-W', $timestamp);
        }
        if ($this->intervalSeconds >= 86400) {
            return date('Y-m-d', $timestamp);
        }

        return (string) intdiv($timestamp, $this->intervalSeconds);
    }

    private function wasExecutedForSlot(int $timestamp): bool
    {
        return get_transient($this->lastRunKey()) === $this->currentSlot($timestamp);
    }

    private function markExecutedForSlot(): void
    {
        set_transient(
            $this->lastRunKey(),
            $this->currentSlot(),
            max(120, $this->intervalSeconds * 2)
        );
    }

    private function lastRunKey(): string
    {
        return 'scheduler_last_run_' . md5($this->getLockKey());
    }

    private function slotLockSeconds(): int
    {
        return max(120, min($this->intervalSeconds, 86400));
    }
}
