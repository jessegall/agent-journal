<?php

declare(strict_types=1);

namespace Domain\Artifacts\Data;

use App\Engine\Attributes\KeyedByName;
use App\Engine\Data\JournalData;
use Spatie\LaravelData\Optional;

/**
 * The design system an agent draws with, as it is told of it.
 */
final class SystemAnswerData extends JournalData
{
    /**
     * @param  string  $id
     * @param  string  $title
     * @param  int  $version
     * @param  string  $countsBecause
     * @param  string|Optional  $from
     * @param  array<string, array<string, string>|string>|Optional  $values
     * @param  int|Optional  $valuesNotGiven
     * @param  list<string>|Optional  $components
     * @param  string|Optional  $rulesNote
     * @param  string  $rules
     */
    public function __construct(
        public readonly string $id,
        public readonly string $title,
        public readonly int $version,
        public readonly string $countsBecause,
        public readonly string|Optional $from,
        #[KeyedByName('the group of values, such as color')]
        public readonly array|Optional $values,
        public readonly int|Optional $valuesNotGiven,
        public readonly array|Optional $components,
        public readonly string|Optional $rulesNote,
        public readonly string $rules,
    ) {}
}
