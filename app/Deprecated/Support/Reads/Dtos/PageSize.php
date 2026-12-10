<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Reads\Dtos;

use App\Deprecated\Support\Reads\ReadConfiguration;
use Illuminate\Container\Container;
use Illuminate\Validation\ValidationException;
use Spatie\LaravelData\Dto;

/**
 * The number of rows a list page shows: 50 unless asked, never above reads.page_max, refused before any query.
 *
 * @deprecated
 */
final class PageSize extends Dto
{
    private function __construct(public readonly int $records) {}

    /**
     * @throws ValidationException
     */
    public static function of(int|null $records = null): self
    {
        $settings = Container::getInstance()->make(ReadConfiguration::class);
        $requested = $records ?? $settings->defaultLimit;
        $maximum = $settings->pageMax;

        if (self::isOutsidePageLimits($requested, $maximum)) {
            throw ValidationException::withMessages(
                ['per_page' => "A page shows 1 to {$maximum} rows, not {$requested}."],
            );
        }

        return new self($requested);
    }

    private static function isOutsidePageLimits(int $requested, int $maximum): bool
    {
        return $requested < 1 || $requested > $maximum;
    }
}
