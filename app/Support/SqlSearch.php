<?php

namespace App\Support;

use Illuminate\Support\Carbon;

class SqlSearch
{
    /**
     * Escape SQL LIKE wildcard characters (% _ \) so user search input is treated literally.
     */
    public static function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], trim($value));
    }

    /**
     * Build a half-open UTC date range [start, end) from ISO date/datetime strings.
     *
     * @return array{0: Carbon|null, 1: Carbon|null}
     */
    public static function halfOpenUtcRange(?string $from, ?string $to): array
    {
        $start = $from ? Carbon::parse($from, 'UTC')->startOfDay()->utc() : null;
        $end = $to ? Carbon::parse($to, 'UTC')->addDay()->startOfDay()->utc() : null;

        return [$start, $end];
    }
}
