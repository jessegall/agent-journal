<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Command;
use App\Engine\Domains\Attributes\TextColumns;
use App\Engine\Domains\Contracts\ShippedRecord;
use App\Engine\Domains\Contracts\TextRevision;
use App\Engine\Domains\Contracts\WrittenText;
use App\Engine\Domains\RootModel;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\EditorFieldsData;
use App\Http\Data\EditorTextData;
use App\Http\Data\PageActionData;
use App\Http\Menus\RecordMenu;
use App\Http\Types\FieldLimitReader;

/**
 * Makes a written text ready for the page it is read and written on: as it is now, or as it was in one of its versions.
 */
final readonly class EditorTextReader
{
    public function __construct(
        private ActorNameReader $names,
        private CurrentActor $current,
        private RecordNumberWriter $numbers,
        private FieldLimitReader $limits,
    ) {}

    /**
     * The text as it is now.
     *
     * @param  RootModel&WrittenText  $text
     * @param  array<string, string>  $placeholders  what can be written between {{ and }}, with what stands there later
     * @param  Option<class-string<Command>>  $saveCommand  none for a text that is only read
     * @param  Option<PageActionData>  $primaryAction
     * @param  Option<string>  $previousBody  the text it is a change of, for one that shows what changed in it
     * @return EditorTextData
     */
    public function newestOf(
        RootModel&WrittenText $text,
        array $placeholders = [],
        Option $saveCommand = new None(),
        Option $primaryAction = new None(),
        Option $previousBody = new None(),
    ): EditorTextData {
        $reference = RecordReference::of($text);
        $newest = $text->findNewestRevision();

        $writerId = $newest
            ->map(static fn (TextRevision $revision): string => $revision->actor_id)
            ->getOrElse($this->current->actor()->actorId());

        $authorTime = $newest
            ->filterNot(fn (): bool => $text->isDraft() || $this->isAsShipped($text))
            ->map(static fn (TextRevision $revision): string => $revision->updated_at->toIso8601String());

        $saveHref = $saveCommand->map(ReaderActionAddress::of(?, $text->id, ReaderActionAddress::QUIET));
        $titleName = TextColumns::of($text)->title;

        $fields = EditorFieldsData::from([
            'titleLimit' => $saveCommand->flatMap($this->limits->limitIn(?, $titleName)),
            'filesHref' => route('texts.files.add', [$reference->type, $reference->id]),
            'contextMenu' => RecordMenu::referenceOf($text),
            'placeholders' => $placeholders,
        ]);

        return EditorTextData::builder()
            ->key($text->id)
            ->title($text->writtenTitle())
            ->shownTitle($text->shownTitle())
            ->titleName($titleName)
            ->body($text->writtenBody())
            ->textVersion($text->textVersion())
            ->authorName($this->writerNameOf($text, $writerId))
            ->authorLine($this->authorLineOf($text, $writerId))
            ->authorTime($authorTime)
            ->saveHref($saveHref)
            ->fields($fields)
            ->recordNames($this->numbers->namesIn($text->writtenBody()))
            ->primaryAction($primaryAction)
            ->previousBody($previousBody)
            ->build();
    }

    /**
     * The text as it was in the version, which is only read, with the way to restore it.
     *
     * @param  RootModel&WrittenText  $text
     * @param  TextRevision  $revision
     * @param  class-string<Command>  $restoreCommand
     * @return EditorTextData
     */
    public function versionOf(
        RootModel&WrittenText $text,
        TextRevision $revision,
        string $restoreCommand,
    ): EditorTextData {
        $writer = $this->writerNameOf($text, $revision->actor_id);
        $previous = $text->findRevision($revision->number - 1);

        $restore = PageActionData::ofCommand(__('core.editor.actions.restore'), $restoreCommand, $text->id, [
            'revision' => $revision->id,
            'notice' => __('core.editor.actions.restored'),
        ]);

        $previousBody = $previous->map(static fn (TextRevision $before): string => $before->writtenBody());

        return EditorTextData::builder()
            ->key($revision->id)
            ->title($revision->writtenTitle())
            ->shownTitle($text->shownTitle())
            ->titleName(TextColumns::of($text)->title)
            ->body($revision->writtenBody())
            ->textVersion($text->textVersion())
            ->authorName($writer)
            ->authorLine($writer)
            ->authorTime($revision->created_at->toIso8601String())
            ->primaryAction($restore)
            ->recordNames($this->numbers->namesIn($revision->writtenBody()))
            ->previousBody($previousBody)
            ->build();
    }

    /**
     * The name of who wrote in the text: the journal for one that comes with it.
     */
    private function writerNameOf(WrittenText $text, string $writerId): string
    {
        if ($text->isShipped()) {
            return __('core.editor.journal');
        }

        return $this->names->nameOrGone($writerId);
    }

    /**
     * Who wrote in the text last; that only you see it while it is a draft.
     */
    private function authorLineOf(WrittenText $text, string $writerId): string
    {
        if ($text->isDraft()) {
            return __('core.editor.draft_line');
        }

        if ($this->isAsShipped($text)) {
            return __('core.editor.built_in');
        }

        if ($text->isShipped()) {
            return __('core.editor.journal');
        }

        if ($writerId === $this->current->actor()->actorId()) {
            return __('core.editor.your_line');
        }

        return __('core.editor.author_line', ['name' => $this->names->nameOrGone($writerId)]);
    }

    /**
     * Whether the text is one that comes with the journal and holds what it ships.
     */
    private function isAsShipped(WrittenText $text): bool
    {
        return $text instanceof ShippedRecord && $text->isShipped() && $text->changedParts() === [];
    }
}
