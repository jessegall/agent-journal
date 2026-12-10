<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners\Marks;

use App\Engine\Pages\Enums\Icon;
use App\Deprecated\Processes\Enums\Tone;
use Carbon\CarbonImmutable;
use Domain\Chat\Contracts\Marks\ChatMark;
use Domain\Chat\Data\MarkSnapshot;
use Domain\Chat\Dtos\MarkChange;
use Domain\Chat\Enums\RunPresentation;
use Domain\Chat\Enums\StateMark;
use Domain\Chat\Events\RunPresentationChanged;

/**
 * A run shown in the conversation it started from: its card is docked there once, and each newer presentation
 * replaces what the card says, from running to how it ended.
 *
 * @deprecated
 */
final readonly class ProcessMark implements ChatMark
{
    public function __construct(private RunPresentationChanged $event) {}

    public function changes(): iterable
    {
        $origin = $this->event->origin;
        $address = $origin->address;

        if ($address === null) {
            return;
        }

        $run = $origin->permissionSubject;
        $shownAt = CarbonImmutable::parse($this->event->firstShownAt);

        yield MarkChange::card($origin, $address, $run, $this->event->revision, $shownAt, $this->snapshot());
    }

    private function snapshot(): MarkSnapshot
    {
        $presentation = $this->event->presentation;

        return match ($presentation) {
            RunPresentation::Starting => $this->view('Process starting', Tone::Neutral, 'Starting', StateMark::Busy),
            RunPresentation::Running => $this->view('Process running', Tone::Neutral, 'Running', StateMark::Busy),
            RunPresentation::Finished => $this->view('Process finished', Tone::Neutral, 'Finished', StateMark::Done),
            RunPresentation::Stopped => $this->view('Process stopped', Tone::Neutral, 'Stopped'),
            RunPresentation::Failed => $this->view('Process failed', Tone::Danger, 'Failed', StateMark::Failed),
            RunPresentation::Lost => $this->view('Process lost', Tone::Danger, 'Lost', StateMark::Failed),
        };
    }

    private function view(string $line, Tone $tone, string $status, StateMark|null $state = null): MarkSnapshot
    {
        $run = $this->event->origin->permissionSubject;

        return MarkSnapshot::bounded($line, Icon::Terminal, $tone, $status, $state, $status, $run);
    }
}
