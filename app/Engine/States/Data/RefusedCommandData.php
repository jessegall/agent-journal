<?php

declare(strict_types=1);

namespace App\Engine\States\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;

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
     */
    public function __construct(
        public readonly string $program,
        public readonly array $words,
        public readonly string $reason,
        public readonly Option $option = new None(),
        public readonly Option $optionValue = new None(),
        public readonly Option $operandContains = new None(),
    ) {}
}
