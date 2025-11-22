// FILE: /app/helpers/ContentHelper.php
<?php

class ContentHelper
{
    public static function excerpt($text, $length = 150)
    {
        $text = strip_tags($text);

        if (strlen($text) <= $length) {
            return $text;
        }

        return substr($text, 0, $length) . '...';
    }

    public static function formatCurrency($amount, $currency = 'USD')
    {
        $symbols = [
            'USD' => '$',
            'EUR' => '€',
            'GBP' => '£'
        ];

        $symbol = $symbols[$currency] ?? $currency . ' ';

        return $symbol . number_format($amount, 2);
    }

    public static function formatNumber($number)
    {
        if ($number >= 1000000) {
            return round($number / 1000000, 1) . 'M';
        } elseif ($number >= 1000) {
            return round($number / 1000, 1) . 'K';
        }

        return $number;
    }

    public static function formatFileSize($bytes)
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $i = 0;

        while ($bytes >= 1024 && $i < count($units) - 1) {
            $bytes /= 1024;
            $i++;
        }

        return round($bytes, 2) . ' ' . $units[$i];
    }

    public static function getYoutubeId($url)
    {
        preg_match('/[\\?\\&]v=([^\\?\\&]+)/', $url, $matches);

        if (isset($matches[1])) {
            return $matches[1];
        }

        preg_match('/youtu\\.be\\/([^\\?\\&]+)/', $url, $matches);

        if (isset($matches[1])) {
            return $matches[1];
        }

        return null;
    }

    public static function getYoutubeThumbnail($url)
    {
        $videoId = self::getYoutubeId($url);

        if ($videoId) {
            return "https://img.youtube.com/vi/{$videoId}/maxresdefault.jpg";
        }

        return null;
    }

    public static function truncate($text, $words = 20)
    {
        $text = strip_tags($text);
        $wordArray = explode(' ', $text);

        if (count($wordArray) <= $words) {
            return $text;
        }

        return implode(' ', array_slice($wordArray, 0, $words)) . '...';
    }
}
