// FILE: /app/helpers/DateTimeHelper.php
<?php

class DateTimeHelper
{
    public static function format($datetime, $format = 'M d, Y')
    {
        if (empty($datetime)) {
            return '';
        }

        return date($format, strtotime($datetime));
    }

    public static function formatWithTime($datetime, $format = 'M d, Y g:i A')
    {
        if (empty($datetime)) {
            return '';
        }

        return date($format, strtotime($datetime));
    }

    public static function ago($datetime)
    {
        if (empty($datetime)) {
            return '';
        }

        $timestamp = strtotime($datetime);
        $diff = time() - $timestamp;

        if ($diff < 60) {
            return 'just now';
        } elseif ($diff < 3600) {
            $mins = floor($diff / 60);
            return $mins . ' minute' . ($mins > 1 ? 's' : '') . ' ago';
        } elseif ($diff < 86400) {
            $hours = floor($diff / 3600);
            return $hours . ' hour' . ($hours > 1 ? 's' : '') . ' ago';
        } elseif ($diff < 604800) {
            $days = floor($diff / 86400);
            return $days . ' day' . ($days > 1 ? 's' : '') . ' ago';
        } elseif ($diff < 2592000) {
            $weeks = floor($diff / 604800);
            return $weeks . ' week' . ($weeks > 1 ? 's' : '') . ' ago';
        } else {
            return self::format($datetime);
        }
    }

    public static function convertToTimezone($datetime, $timezone)
    {
        try {
            $dt = new DateTime($datetime, new DateTimeZone('UTC'));
            $dt->setTimezone(new DateTimeZone($timezone));
            return $dt->format('Y-m-d H:i:s');
        } catch (Exception $e) {
            return $datetime;
        }
    }

    public static function convertToUTC($datetime, $timezone)
    {
        try {
            $dt = new DateTime($datetime, new DateTimeZone($timezone));
            $dt->setTimezone(new DateTimeZone('UTC'));
            return $dt->format('Y-m-d H:i:s');
        } catch (Exception $e) {
            return $datetime;
        }
    }
}
