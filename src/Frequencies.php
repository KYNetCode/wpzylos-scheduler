<?php

declare(strict_types=1);

namespace WPZylos\Framework\Scheduler;

/**
 * Frequency methods for scheduled tasks.
 *
 * @package WPZylos\Framework\Scheduler
 */
trait Frequencies
{
    /**
     * The cron expression interval in seconds.
     */
    protected int $intervalSeconds = 3600;

    /**
     * Specific time constraint (HH:MM format).
     */
    protected ?string $atTime = null;

    /**
     * Day of week constraint (0=Sunday, 6=Saturday).
     */
    protected ?int $dayOfWeek = null;

    /**
     * Day of month constraint (1-31).
     */
    protected ?int $dayOfMonth = null;

    /**
     * Minute of hour constraint.
     */
    protected ?int $atMinute = null;

    /**
     * Run every minute.
     *
     * @return static
     */
    public function everyMinute(): static
    {
        $this->resetCalendarConstraints();
        $this->intervalSeconds = 60;

        return $this;
    }

    /**
     * Run every five minutes.
     *
     * @return static
     */
    public function everyFiveMinutes(): static
    {
        $this->resetCalendarConstraints();
        $this->intervalSeconds = 300;

        return $this;
    }

    /**
     * Run every ten minutes.
     *
     * @return static
     */
    public function everyTenMinutes(): static
    {
        $this->resetCalendarConstraints();
        $this->intervalSeconds = 600;

        return $this;
    }

    /**
     * Run every fifteen minutes.
     *
     * @return static
     */
    public function everyFifteenMinutes(): static
    {
        $this->resetCalendarConstraints();
        $this->intervalSeconds = 900;

        return $this;
    }

    /**
     * Run every thirty minutes.
     *
     * @return static
     */
    public function everyThirtyMinutes(): static
    {
        $this->resetCalendarConstraints();
        $this->intervalSeconds = 1800;

        return $this;
    }

    /**
     * Run hourly.
     *
     * @return static
     */
    public function hourly(): static
    {
        $this->resetCalendarConstraints();
        $this->intervalSeconds = 3600;

        return $this;
    }

    /**
     * Run hourly at a specific minute.
     *
     * @param int $minute Minute of the hour (0-59)
     *
     * @return static
     */
    public function hourlyAt(int $minute): static
    {
        if ($minute < 0 || $minute > 59) {
            throw new \InvalidArgumentException('Hourly minute must be between 0 and 59.');
        }

        $this->resetCalendarConstraints();
        $this->intervalSeconds = 3600;
        $this->atMinute = $minute;

        return $this;
    }

    /**
     * Run daily at midnight.
     *
     * @return static
     */
    public function daily(): static
    {
        $this->resetCalendarConstraints();
        $this->intervalSeconds = 86400;
        $this->atTime = '00:00';

        return $this;
    }

    /**
     * Run daily at a specific time.
     *
     * @param string $time Time in HH:MM format
     *
     * @return static
     */
    public function dailyAt(string $time): static
    {
        $this->resetCalendarConstraints();
        $this->intervalSeconds = 86400;
        $this->atTime = $this->validateTime($time);

        return $this;
    }

    /**
     * Run weekly (Sunday at midnight).
     *
     * @return static
     */
    public function weekly(): static
    {
        $this->resetCalendarConstraints();
        $this->intervalSeconds = 604800;
        $this->dayOfWeek = 0;
        $this->atTime = '00:00';

        return $this;
    }

    /**
     * Run weekly on a specific day and time.
     *
     * @param int $day Day of week (0=Sunday, 6=Saturday)
     * @param string $time Time in HH:MM format
     *
     * @return static
     */
    public function weeklyOn(int $day, string $time = '00:00'): static
    {
        if ($day < 0 || $day > 6) {
            throw new \InvalidArgumentException('Weekly day must be between 0 and 6.');
        }

        $this->resetCalendarConstraints();
        $this->intervalSeconds = 604800;
        $this->dayOfWeek = $day;
        $this->atTime = $this->validateTime($time);

        return $this;
    }

    /**
     * Run monthly (1st at midnight).
     *
     * @return static
     */
    public function monthly(): static
    {
        $this->resetCalendarConstraints();
        $this->intervalSeconds = 2592000; // ~30 days
        $this->dayOfMonth = 1;
        $this->atTime = '00:00';

        return $this;
    }

    /**
     * Run monthly on a specific day and time.
     *
     * @param int $day Day of month (1-31)
     * @param string $time Time in HH:MM format
     *
     * @return static
     */
    public function monthlyOn(int $day, string $time = '00:00'): static
    {
        if ($day < 1 || $day > 31) {
            throw new \InvalidArgumentException('Monthly day must be between 1 and 31.');
        }

        $this->resetCalendarConstraints();
        $this->intervalSeconds = 2592000;
        $this->dayOfMonth = $day;
        $this->atTime = $this->validateTime($time);

        return $this;
    }

    /**
     * Get the interval in seconds.
     *
     * @return int
     */
    public function getIntervalSeconds(): int
    {
        return $this->intervalSeconds;
    }

    private function resetCalendarConstraints(): void
    {
        $this->atTime = null;
        $this->dayOfWeek = null;
        $this->dayOfMonth = null;
        $this->atMinute = null;
    }

    private function validateTime(string $time): string
    {
        if (!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $time)) {
            throw new \InvalidArgumentException('Time must use the 24-hour HH:MM format.');
        }

        return $time;
    }
}
