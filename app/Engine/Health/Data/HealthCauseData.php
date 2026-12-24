<?php

declare(strict_types=1);

namespace App\Engine\Health\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Something a measure comes from: its name, how much of it, or which one, what is known of it, and where the user acts
 * on it.
 */
#[TypeScript]
final class HealthCauseData extends JournalData
{
    /**
     * @param  string  $name
     * @param  string  $value
     * @param  list<HealthFactData>  $facts
     * @param  Option<string>  $href
     */
    public function __construct(
        public readonly string $name,
        public readonly string $value,
        #[DataCollectionOf(HealthFactData::class)]
        public readonly array $facts = [],
        public readonly Option $href = new None(),
    ) {}

    /**
     * The cause with a fact for each label that has a value.
     *
     * @param  string  $name
     * @param  string  $value
     * @param  array<string, string|Option<string>>  $facts  each value by its label
     * @param  Option<string>  $href
     * @return self
     */
    public static function of(string $name, string $value, array $facts = [], Option $href = new None()): self
    {
        $known = [];

        foreach ($facts as $label => $fact) {
            foreach (self::textOf($fact) as $text) {
                $known[] = HealthFactData::ofPair($label, $text);
            }
        }

        return new self($name, $value, $known, $href);
    }

    /**
     * The text of the fact; none when it is not known.
     *
     * @param  string|Option<string>  $fact
     * @return Option<string>
     */
    private static function textOf(string|Option $fact): Option
    {
        if ($fact instanceof Option) {
            return $fact;
        }

        return new Some($fact);
    }
}
