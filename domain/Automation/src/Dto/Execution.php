<?php

declare(strict_types=1);

namespace Domain\Automation\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Records\RecordReference;
use Domain\Automation\Data\ActionData;
use Domain\Automation\Enums\RunCause;
use Domain\Automation\Models\Automation;
use Domain\Automation\Models\AutomationRun;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * What an action gets to do its work with: the run it is done for, whose id is the same however often the work is
 * tried, and who made the automation, where it stands and the values it was given.
 */
final class Execution extends JournalDto
{
    /**
     * @param  string  $runId
     * @param  string  $title  what the automation is called
     * @param  string  $makerId
     * @param  string  $automationId
     * @param  RecordReference  $home
     * @param  ActionData  $action  with its values and the person it is for
     */
    public function __construct(
        #[Ulid]
        public readonly string $runId,
        public readonly string $title,
        #[Ulid]
        public readonly string $makerId,
        #[Ulid]
        public readonly string $automationId,
        public readonly RecordReference $home,
        public readonly ActionData $action,
    ) {}

    /**
     * What the automation does in the run.
     */
    public static function ofRun(Automation $automation, AutomationRun $run): self
    {
        return new self(
            $run->id,
            $automation->title,
            $automation->actor_id,
            $automation->id,
            $automation->homeReference(),
            self::actionOf($automation, $run),
        );
    }

    /**
     * What the run does: the action of the automation, with what its check printed in the texts.
     */
    private static function actionOf(Automation $automation, AutomationRun $run): ActionData
    {
        if ($run->cause->isNot(RunCause::Check)) {
            return $automation->action;
        }

        return $automation->action->withOutput($run->check_output->getOrElse(''));
    }

    /**
     * The record that identifies this run across attempts.
     */
    public function reference(): RecordReference
    {
        return RecordReference::to(AutomationRun::class, $this->runId);
    }
}
