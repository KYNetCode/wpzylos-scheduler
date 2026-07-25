<?php

declare(strict_types=1);

namespace WPZylos\Framework\Scheduler;

use WPZylos\Framework\Core\Contracts\ApplicationInterface;
use WPZylos\Framework\Core\Contracts\ServiceProviderInterface;

/**
 * Scheduler service provider.
 *
 * Registers the Schedule singleton and hooks into WP-Cron
 * to run due tasks automatically.
 *
 * @package WPZylos\Framework\Scheduler
 */
class SchedulerServiceProvider implements ServiceProviderInterface
{
    /**
     * Register scheduler services.
     *
     * @param ApplicationInterface $app Application instance
     *
     * @return void
     */
    public function register(ApplicationInterface $app): void
    {
        $app->singleton(Schedule::class, fn() => new Schedule());
        $app->singleton('scheduler', fn() => $app->make(Schedule::class));
    }

    /**
     * Boot scheduler — register cron hooks and schedules.
     *
     * @param ApplicationInterface $app Application instance
     *
     * @return void
     */
    public function boot(ApplicationInterface $app): void
    {
        $context = $app->context();
        $hookName = $context->cronHook('run_scheduler');

        // Register custom minute-level cron schedule
        add_filter('cron_schedules', function (array $schedules) use ($context) {
            $scheduleName = $context->prefix() . 'every_minute';

            if (!isset($schedules[$scheduleName])) {
                $schedules[$scheduleName] = [
                    'interval' => 60,
                    'display' => __('Every Minute', 'wpzylos-scheduler'),
                ];
            }

            return $schedules;
        });

        // Register the cron action to run due tasks
        add_action($hookName, function () use ($app) {
            $schedule = $app->make(Schedule::class);
            $schedule->run();
        });

        // Schedule the recurring event if not already scheduled
        add_action('init', function () use ($hookName, $context) {
            if (!wp_next_scheduled($hookName)) {
                $scheduled = wp_schedule_event(
                    time(),
                    $context->prefix() . 'every_minute',
                    $hookName,
                    [],
                    true
                );

                if (is_wp_error($scheduled)) {
                    do_action('wpzylos_scheduler_registration_failed', $hookName, $scheduled);
                }
            }
        });
    }
}
