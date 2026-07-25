<?php

defined('ABSPATH') || exit;

declare(strict_types=1);

/**
 * PHPUnit bootstrap with WordPress function mocks for Scheduler package.
 */

require_once dirname(__DIR__) . '/vendor/autoload.php';

// Track hook calls
$GLOBALS['wp_actions'] = [];
$GLOBALS['wp_filters'] = [];
$GLOBALS['fired_actions'] = [];
$GLOBALS['applied_filters'] = [];
$GLOBALS['wp_transients'] = [];
$GLOBALS['wp_scheduled_events'] = [];

if (!function_exists('add_action')) {
    function add_action($tag, $callback, $priority = 10, $args = 1)
    {
        $GLOBALS['wp_actions'][$tag][] = [
            'callback' => $callback,
            'priority' => $priority,
        ];
    }
}

if (!function_exists('add_filter')) {
    function add_filter($tag, $callback, $priority = 10, $args = 1)
    {
        $GLOBALS['wp_filters'][$tag][] = [
            'callback' => $callback,
            'priority' => $priority,
        ];
    }
}

if (!function_exists('do_action')) {
    function do_action($tag, ...$args)
    {
        $GLOBALS['fired_actions'][$tag] = $args;
    }
}

if (!function_exists('apply_filters')) {
    function apply_filters($tag, $value, ...$args)
    {
        $GLOBALS['applied_filters'][$tag] = $value;
        return $value;
    }
}

if (!function_exists('remove_action')) {
    function remove_action($tag, $callback, $priority = 10)
    {
        return true;
    }
}

if (!function_exists('remove_filter')) {
    function remove_filter($tag, $callback, $priority = 10)
    {
        return true;
    }
}

// Transient mocks (used by ManagesLocks)
if (!function_exists('get_transient')) {
    function get_transient($transient)
    {
        return $GLOBALS['wp_transients'][$transient] ?? false;
    }
}

if (!function_exists('set_transient')) {
    function set_transient($transient, $value, $expiration = 0)
    {
        $GLOBALS['wp_transients'][$transient] = $value;
        return true;
    }
}

if (!function_exists('delete_transient')) {
    function delete_transient($transient)
    {
        unset($GLOBALS['wp_transients'][$transient]);
        return true;
    }
}

// WP-Cron mocks
if (!function_exists('wp_next_scheduled')) {
    function wp_next_scheduled($hook, $args = [])
    {
        return $GLOBALS['wp_scheduled_events'][$hook] ?? false;
    }
}

if (!function_exists('wp_schedule_event')) {
    function wp_schedule_event($timestamp, $recurrence, $hook, $args = [])
    {
        $GLOBALS['wp_scheduled_events'][$hook] = $timestamp;
        return true;
    }
}

if (!function_exists('wp_unschedule_event')) {
    function wp_unschedule_event($timestamp, $hook, $args = [])
    {
        unset($GLOBALS['wp_scheduled_events'][$hook]);
        return true;
    }
}

// Time mocks
if (!function_exists('current_time')) {
    function current_time($type, $gmt = 0)
    {
        if ($type === 'timestamp') {
            return time();
        }
        if ($type === 'mysql') {
            return date('Y-m-d H:i:s');
        }
        return time();
    }
}

// Multisite mock
if (!function_exists('is_multisite')) {
    function is_multisite()
    {
        return false;
    }
}

// Cron check mock
if (!function_exists('wp_doing_cron')) {
    function wp_doing_cron()
    {
        return true;
    }
}
