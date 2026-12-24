<?php

declare(strict_types=1);

namespace Domain\Plugins\Dto;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Illuminate\Support\Arr;

/**
 * A rule a check did not look with, at one file or at all of them, and why.
 */
final readonly class SkippedRule
{
    /**
     * @param  Option<string>  $rule
     * @param  Option<string>  $file  none for a rule left out for every file
     * @param  Option<string>  $reason
     */
    public function __construct(
        public Option $rule = new None(),
        public Option $file = new None(),
        public Option $reason = new None(),
    ) {}

    /**
     * What a report says of one, without the parts of an unknown shape.
     *
     * @param  array<array-key, mixed>  $stored
     * @return self
     */
    public static function fromStored(array $stored): self
    {
        return new self(
            self::textOf($stored, 'rule'),
            self::textOf($stored, 'file'),
            self::textOf($stored, 'reason'),
        );
    }

    /**
     * Whether no rule at all looked at the file; a run of before the rules had a common name names none.
     */
    public function isWholeFile(): bool
    {
        $isEveryRule = $this->rule->isEmpty() || $this->rule->isSameAs(new Some(CheckReport::EVERY_RULE));

        return $this->file->isDefined() && $isEveryRule;
    }

    /**
     * The text the report gives under the key; none for anything else.
     *
     * @param  array<array-key, mixed>  $stored
     * @param  string  $key
     * @return Option<string>
     */
    private static function textOf(array $stored, string $key): Option
    {
        return Option::fromValue(Arr::get($stored, $key))->filter(is_scalar(...))->map(strval(...));
    }
}
