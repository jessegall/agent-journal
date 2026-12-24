<?php

declare(strict_types=1);

namespace Domain\Automation\Instructions;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Instructions\Attributes\PlaceholderKey;
use App\Engine\Instructions\Contracts\InstructionPlaceholder;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Automation\Data\CheckResultData;
use Illuminate\Support\Number;
use Override;

/**
 * How many characters of what a check printed are kept.
 */
#[PlaceholderKey('automations.check_output')]
final readonly class CheckOutputPlaceholder implements InstructionPlaceholder
{
    #[Override]
    public function description(): string
    {
        return __('automation.instructions.check_output');
    }

    #[Override]
    public function valueFor(Actor $actor): Option
    {
        return new Some((string) Number::format(CheckResultData::OUTPUT_LIMIT));
    }
}
