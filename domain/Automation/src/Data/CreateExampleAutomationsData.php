<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Data\CommandData;
use App\Engine\Records\Attributes\RecordReferenceText;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Attributes\Validation\Rule;

/**
 * Which examples become automations, where they stand and in which time zone their times are.
 */
final class CreateExampleAutomationsData extends CommandData
{
    /**
     * The most examples made at once.
     */
    public const int EXAMPLE_LIMIT = 50;

    /**
     * @param  string  $place
     * @param  list<string>  $examples  the keys of the examples
     * @param  string  $timezone
     */
    public function __construct(
        #[RecordReferenceText]
        public readonly string $place,
        #[Min(1), Max(self::EXAMPLE_LIMIT)]
        public readonly array $examples,
        #[Rule('timezone:all_with_bc')]
        public readonly string $timezone,
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  string  $place
     * @param  list<string>  $examples
     * @param  string  $timezone
     * @return static
     */
    public static function new(string $place, array $examples, string $timezone): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
