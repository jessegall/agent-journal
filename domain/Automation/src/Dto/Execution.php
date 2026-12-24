<?php

declare(strict_types=1);

namespace Domain\Automation\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use Domain\Automation\Data\ActionData;
use Domain\Automation\Enums\RunCause;
use Domain\Automation\Models\Automation;
use Domain\Automation\Models\AutomationRun;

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
     * @param  RecordReference  $home
     * @param  ActionData  $action  with its values and the person it is for
     */
    public function __construct(
        public readonly string $runId,
        public readonly string $title,
        public readonly string $makerId,
        public readonly RecordReference $home,
        public readonly ActionData $action,
    ) {}

    /**
     * What the automation does in the run.
     */
    public static function ofRun(Automation $automation, AutomationRun $run): self
    {
        $home = $automation->homeReference();
        $action = $automation->action;

        if ($run->cause->is(RunCause::Check)) {
            $output = $run->check_output->getOrElse('');
            $input = $action->input;

            foreach (['text', 'title', 'brief', 'work', 'role'] as $field) {
                foreach (Option::fromArraysValue($input, $field) as $text) {
                    $input[$field] = str_replace('{output}', $output, $text);
                }
            }

            $action = new ActionData($action->key, $input, $action->recipientId);
        }

        return new self($run->id, $automation->title, $automation->actor_id, $home, $action);
    }

    /**
     * The record that identifies this run across attempts.
     */
    public function reference(): RecordReference
    {
        return RecordReference::to(AutomationRun::class, $this->runId);
    }
}
