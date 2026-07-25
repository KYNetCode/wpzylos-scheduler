<?php

declare(strict_types=1);

namespace WPZylos\Framework\Scheduler;

/**
 * Manages transient-based locks for preventing task overlap.
 *
 * @package WPZylos\Framework\Scheduler
 */
trait ManagesLocks
{
    /**
     * Whether this task should prevent overlapping.
     */
    protected bool $preventOverlap = false;

    /**
     * Lock expiration in minutes.
     */
    protected int $lockExpiresAt = 1440;

    /**
     * Prevent task from overlapping with itself.
     *
     * @param int $expiresAt Lock expiration in minutes (default: 24 hours)
     *
     * @return static
     */
    public function withoutOverlapping(int $expiresAt = 1440): static
    {
        $this->preventOverlap = true;
        $this->lockExpiresAt = $expiresAt;

        return $this;
    }

    /**
     * Acquire the overlap lock.
     *
     * @param string $key Lock key
     *
     * @return bool True if lock acquired
     */
    protected function acquireLock(string $key, ?int $expiration = null): bool
    {
        $lockKey = 'scheduler_lock_' . md5($key);

        if (get_transient($lockKey)) {
            return false;
        }

        set_transient($lockKey, time(), $expiration ?? ($this->lockExpiresAt * 60));

        return true;
    }

    /**
     * Release the overlap lock.
     *
     * @param string $key Lock key
     *
     * @return void
     */
    protected function releaseLock(string $key): void
    {
        delete_transient('scheduler_lock_' . md5($key));
    }
}
