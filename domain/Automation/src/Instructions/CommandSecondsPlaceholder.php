<?php

declare(strict_types=1);

namespace Domain\Automation\Instructions;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Instructions\Attributes\PlaceholderKey;
use App\Engine\Instructions\Contracts\InstructionPlaceholder;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Automation\Dto\BoundedCheck;
use Illuminate\Support\Number;
use Override;

/**
 * How many seconds the command of a check may take.
 */
#[PlaceholderKey('automations.check_seconds')]
final readonly class CommandSecondsPlaceholder implements InstructionPlaceholder
{
    #[Override]
    public function description(): string
    {
        return __('automation.instructions.check_seconds');
    }

    #[Override]
    public function valueFor(Actor $actor): Option
    {
        return new Some((string) Number::format(BoundedCheck::SECONDS));
    }
}
