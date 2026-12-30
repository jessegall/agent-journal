<?php

declare(strict_types=1);

namespace Domain\Chat\Marks;

use App\Engine\Data\PageComponentData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Engine\Shell\Contracts\ProcessReader;
use App\Engine\Shell\Dto\ProcessObservation;
use App\Engine\Shell\Models\Process;
use App\Http\Data\PageActionData;
use App\Http\Dialogs\Enums\DialogHeight;
use Carbon\CarbonImmutable;
use Domain\Chat\Attributes\OpensAtHeight;
use Domain\Chat\Commands\CreateDockItem\CreateDockItemCommand;
use Domain\Chat\Contracts\MarkDialog;
use Domain\Chat\Data\MarkDialogData;
use Domain\Chat\Data\ProcessMarkData;
use Domain\Chat\Enums\ProcessOutcome;
use Domain\Chat\Models\DockItem;
use Domain\Chat\Policies\ChatPolicy;
use Domain\Chat\Resources\ChatMarkResource;
use Override;

/**
 * Opens the mark of a command: the command line, how long it ran, the last lines it printed and what
 * became of it, read again while it runs, with Dock to keep it in view; the summary alone for a process that is gone or not of the mark's run.
 */
#[OpensAtHeight(DialogHeight::Tall)]
final readonly class ProcessDialog implements MarkDialog
{
    private const string COMPONENT = 'exports/ProcessMark';

    public function __construct(private ProcessReader $processes, private ChatPolicy $policy) {}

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
        $now = CarbonImmutable::now();
        $content = ProcessMarkData::fromObservation($seen, $now);
        $component = PageComponentData::ofPage(self::class, self::COMPONENT);

        $dock = $this->dockActionOf($mark, $seen->process->id);
        $dialog = MarkDialogData::content($mark, $component, $content, $dock);

        $words = ProcessOutcome::wordsOf($seen, $now);

        return $dialog->withStatus($outcome->isBusy(), $words);
    }

    /**
     * The action that docks the command in the mark's chat; none while its card is there or the viewer only reads along.
     *
     * @param  ChatMarkResource  $mark
     * @param  string  $processId
     * @return Option<PageActionData>
     */
    private function dockActionOf(ChatMarkResource $mark, string $processId): Option
    {
        $record = RecordReference::to(Process::class, $processId);

        if (! $this->policy->write($mark->inboxId) || self::isDocked($mark->inboxId, $record)) {
            return None::create();
        }

        $label = __('chat.mark_dialog.dock');
        $values = ['record' => $record->toText()];

        return new Some(PageActionData::ofCommand($label, CreateDockItemCommand::class, $mark->inboxId, $values));
    }

    /**
     * Whether the record is docked in the chat.
     */
    private static function isDocked(string $inboxId, RecordReference $record): bool
    {
        return DockItem::query()->openIn($inboxId)->openOfRecord($record)->exists();
    }
}
