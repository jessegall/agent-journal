<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use Domain\Chat\Enums\MarkSubjectType;
use Spatie\LaravelData\Data;

/**
 * What a chat mark is about, kept with its snapshot so its dialog can show it: its type and its key, such as a
 * skill's key.
 *
 * @deprecated
 */
final class MarkSubject extends Data
{
    public function __construct(
        public readonly MarkSubjectType $type,
        public readonly string $key,
    ) {}
}
