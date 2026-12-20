<?php

declare(strict_types=1);

namespace Domain\Chat\Marks;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Shell\Contracts\ProcessReader;
use App\Engine\Shell\Dto\ProcessObservation;
use App\Http\Data\PageComponentData;
use App\Http\Dialogs\Enums\DialogHeight;
use Carbon\CarbonImmutable;
use Domain\Chat\Attributes\OpensAtHeight;
use Domain\Chat\Contracts\MarkDialog;
use Domain\Chat\Data\MarkDialogData;
use Domain\Chat\Data\ProcessMarkData;
use Domain\Chat\Enums\ProcessOutcome;
use Domain\Chat\Resources\ChatMarkResource;
use Override;

/**
 * Opens the mark of a command: the command line, how long it ran, the last lines it printed and what
 * became of it, read again while it runs; the summary alone for a process that is gone or not of the mark's run.
 */
#[OpensAtHeight(DialogHeight::Tall)]
final readonly class ProcessDialog implements MarkDialog
{
    /**
     * The component.
     */
    private const string COMPONENT = 'exports/ProcessMark';

    public function __construct(private ProcessReader $processes) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function version(): int
    {
        return 1;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(ChatMarkResource $mark, array $payload): MarkDialogData
    {
        $processId = $mark->processId->filter(static fn (string $id): bool => $id === ($payload['id'] ?? null));
        $observation = $processId->flatMap($this->observationOf($mark, ?));

        foreach ($observation as $seen) {
            return $this->dialogOf($mark, $seen);
        }

        return MarkDialogData::unavailable($mark);
    }

    /**
     * The process as it stands now in the mark's run; none for a mark without a run.
     *
     * @param  ChatMarkResource  $mark
     * @param  string  $processId
     * @return Option<ProcessObservation>
     */
    private function observationOf(ChatMarkResource $mark, string $processId): Option
    {
        return $mark->runId->flatMap($this->processes->observation($processId, ?, $mark->actorId));
    }

    /**
     * The dialog of the command as it stands now.
     */
    private function dialogOf(ChatMarkResource $mark, ProcessObservation $seen): MarkDialogData
    {
        $outcome = ProcessOutcome::of($seen->process);
        $content = ProcessMarkData::fromObservation($seen, CarbonImmutable::now());
        $component = PageComponentData::ofPage(self::class, self::COMPONENT);

        $dialog = MarkDialogData::content($mark, $component, $content, None::create());

        return $dialog->withStatus($outcome->is(ProcessOutcome::Running), $outcome->label());
    }
}
