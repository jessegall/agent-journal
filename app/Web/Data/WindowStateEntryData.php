<?php

declare(strict_types=1);

namespace App\Web\Data;

use Spatie\LaravelData\Data;

/**
 * One window's state as the browser sends it in the window state header: the instance and its fields,
 * each checked against the window's declaration before it is kept.
 */
final class WindowStateEntryData extends Data
{
    /**
     * @param  array<array-key, mixed>  $fields
     */
    public function __construct(
        public readonly string $instance,
        public readonly array $fields = [],
    ) {}
}
