<?php

declare(strict_types=1);

namespace App\Engine\States\Data;

use App\Casts\OptionCast;
use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Spatie\LaravelData\Attributes\WithCast;

/**
 * Refuses a written program and its first operands, with an optional required flag and fragment of the next operand.
 */
final class RefusedCommandData extends JournalData
{
    /**
     * @param  string  $program
     * @param  list<string>  $words  leading operands, with * matching one operand
     * @param  string  $reason
     * @param  Option<string>  $option  flag required anywhere before --
     * @param  Option<string>  $optionValue  required value of that flag
     * @param  Option<string>  $operandContains  text required in the next operand
     * @param  Option<string>  $key  comes back once the agent was told
     * @param  Option<SharedRefusalData>  $shared  for a refusal told as one with those of other rules
     * @param  list<string>  $unlessOptions  options after the first word that let the command through, such as -c
     */
    public function __construct(
        public readonly string $program,
        public readonly array $words,
        public readonly string $reason,
        public readonly Option $option = new None(),
        public readonly Option $optionValue = new None(),
        public readonly Option $operandContains = new None(),
        public readonly Option $key = new None(),
        #[WithCast(OptionCast::class, SharedRefusalData::class)]
        public readonly Option $shared = new None(),
        public readonly array $unlessOptions = [],
    ) {}

    /**
     * The same command, refused until the agent did what the shared refusal asks.
     */
    public function heldUntil(string $key, SharedRefusalData $shared): self
    {
        return clone ($this, [
            'reason' => $shared->told(),
            'key' => new Some($key),
            'shared' => new Some($shared),
        ]);
    }
}
