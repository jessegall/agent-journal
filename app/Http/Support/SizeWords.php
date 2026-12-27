<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Machine\MachineShares;
use Illuminate\Support\Number;

/**
 * How a screen writes an amount of memory or storage: whole megabytes, and from a gigabyte on one decimal.
 */
final readonly class SizeWords
{
    private const int MEGABYTE = 1024 ** 2;

    /**
     * The words for the bytes. Less than a megabyte counts as one, and nothing at all as zero.
     */
    public static function of(int $bytes): string
    {
        $locale = app()->getLocale();

        if ($bytes >= MachineShares::GIGABYTE) {
            $gigabytes = Number::format($bytes / MachineShares::GIGABYTE, 1, locale: $locale);

            return __('core.size_words.gigabytes', ['amount' => $gigabytes]);
        }

        $rounded = (int) round($bytes / self::MEGABYTE);
        $megabytes = Number::format(max(min($bytes, 1), $rounded), 0, locale: $locale);

        return __('core.size_words.megabytes', ['amount' => $megabytes]);
    }
}
