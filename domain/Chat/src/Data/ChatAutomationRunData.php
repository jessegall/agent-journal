<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Option;
use Domain\Automation\AutomationDomain;
use Domain\Automation\Contracts\AutomationRunContract;
use Domain\Automation\Enums\RunStatus;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One time an automation of a chat ran, as its row and the line in the conversation show it.
 */
#[TypeScript]
#[RequiresOptionalDomain(AutomationDomain::class)]
final class ChatAutomationRunData extends JournalData
{
    /**
     * @param  string  $id
     * @param  string  $at
     * @param  string  $outcome  how it ended, such as Sent
     * @param  bool  $hasFailed
     * @param  Option<string>  $reason  why it failed
     */
    public function __construct(
        public readonly string $id,
        public readonly string $at,
        public readonly string $outcome,
        public readonly bool $hasFailed,
        public readonly Option $reason,
    ) {}

    /**
     * The run, with the words of its action once that is done.
     */
    public static function ofRun(AutomationRunContract $run, string $doneLabel): self
    {
        $outcome = $run->status->is(RunStatus::Succeeded) ? $doneLabel : $run->status->label();

        return new self(
            $run->id,
            $run->scheduledAt->toIso8601String(),
            $outcome,
            $run->status->is(RunStatus::Failed),
            $run->reason,
        );
    }
}
