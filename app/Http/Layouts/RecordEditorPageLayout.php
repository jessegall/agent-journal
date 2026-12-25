<?php

declare(strict_types=1);

namespace App\Http\Layouts;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\Attributes\TextColumns;
use App\Engine\Domains\Contracts\WrittenText;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Engine\Reflection\Reflector;
use App\Http\Actions\ReaderActionAddress;
use App\Http\AppContext\BreadcrumbData;
use App\Http\Attributes\DataResolver;
use App\Http\Data\EditorTextData;
use App\Http\Data\PageActionData;
use App\Http\Data\ReaderTitleExtensionData;
use App\Http\Data\TextWordsOfferData;
use App\Http\Dto\EditorCommandSet;
use App\Http\Menus\RecordMenu;
use App\Http\Requests\WrittenTextRequest;
use App\Http\Support\RecordNumberWriter;
use App\Http\Support\TextWordsOfferReader;
use App\Http\Support\TitleExtensionReader;
use Override;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;

/**
 * The full page a record's text is read and written on, or read as it was in one of its versions.
 */
abstract class RecordEditorPageLayout extends EditorPageLayout
{
    #[Hidden, FromContainer(ActorNameReader::class)]
    public ActorNameReader $names;

    #[Hidden, FromContainer(CurrentActor::class)]
    public CurrentActor $current;

    #[Hidden, FromContainer(RecordNumberWriter::class)]
    public RecordNumberWriter $numbers;

    #[Hidden, FromContainer(TextWordsOfferReader::class)]
    public TextWordsOfferReader $wordsOfferReader;

    #[Hidden, FromContainer(TitleExtensionReader::class)]
    public TitleExtensionReader $titleExtensionReader;

    /**
     * {@inheritDoc}
     */
    #[Override]
    final public function title(): string
    {
        return $this->textRequest()->record()->shownTitle();
    }

    /**
     * The request that names the text.
     */
    abstract protected function textRequest(): WrittenTextRequest;

    /**
     * The commands of the text.
     */
    abstract protected function commands(): EditorCommandSet;

    /**
     * The name the routes of the text begin with, such as documents; its list is its index.
     */
    abstract protected function routeName(): string;

    /**
     * The name of the list the text stands in.
     */
    abstract protected function listTitle(): string;

    /**
     * What a published text offers first, such as sending it to the agents; none unless the page has it.
     *
     * @return Option<PageActionData>
     */
    protected function pendingAction(): Option
    {
        return new None();
    }

    /**
     * What can be written between {{ and }} in the text, with what stands there later.
     *
     * @return array<string, string>
     */
    protected function placeholders(): array
    {
        return [];
    }

    /**
     * Whether the text can only be read here, such as one the journal ships; the page then offers no saving.
     */
    protected function isLocked(): bool
    {
        return false;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function textRecords(): array
    {
        return [RecordReference::of($this->textRequest()->record())];
    }

    /**
     * The text this one is a change of, which is then only read with what changed marked in it; none for any other.
     *
     * @return Option<string>
     */
    protected function changedText(): Option
    {
        return new None();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function textOf(): EditorTextData
    {
        if ($this->textRequest()->namesRevision()) {
            return $this->versionText();
        }

        $text = $this->textRequest()->record();
        $reference = RecordReference::of($text);
        $writerId = $text->lastWriterId()->getOrElse($this->current->actor()->actorId());

        $authorTime = Option::when($this->isShared(), $text->changedAt()->toIso8601String(...));
        $changedText = $this->changedText();
        $isWritable = ! $this->isLocked() && $changedText->isEmpty();

        return EditorTextData::builder()
            ->key($text->id)
            ->title($text->writtenTitle())
            ->shownTitle($text->shownTitle())
            ->titleName(TextColumns::of($text)->title)
            ->body($text->writtenBody())
            ->textVersion($text->textVersion())
            ->authorName($this->writerNameOf($text, $writerId))
            ->authorLine($this->authorLineOf($text, $writerId))
            ->authorTime($authorTime)
            ->saveHref(Option::when($isWritable, $this->saveHref(...)))
            ->filesHref(route('texts.files.add', [$reference->type, $reference->id]))
            ->contextMenu(RecordMenu::referenceOf($text))
            ->placeholders($this->placeholders())
            ->recordNames($this->numbers->namesIn($text->writtenBody()))
            ->primaryAction($this->primaryAction($text->id))
            ->previousBody($changedText)
            ->build();
    }

    /**
     * The address the text is saved at.
     */
    private function saveHref(): string
    {
        $text = $this->textRequest()->record();

        return ReaderActionAddress::of($this->commands()->update, $text->id, ReaderActionAddress::QUIET);
    }

    /**
     * What the domains add to the line under the title; nothing until others may open the text.
     *
     * @return list<ReaderTitleExtensionData>
     */
    #[Override]
    final protected function readTitleExtensions(): array
    {
        if (! $this->isShared()) {
            return [];
        }

        return $this->titleExtensionReader->extensionsFor(RecordReference::of($this->textRequest()->record()));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function titleExtensionEvents(): array
    {
        $text = RecordReference::of($this->textRequest()->record());

        return DataResolver::broadcastNamesAt($this->titleExtensionReader->reloadSignals($text), [$text]);
    }

    /**
     * What the domains offer for words chosen in the text; nothing until others may open it.
     *
     * @return list<TextWordsOfferData>
     */
    #[Override]
    final protected function offersOnWords(): array
    {
        if (! $this->isShared()) {
            return [];
        }

        return $this->wordsOfferReader->offersOn(RecordReference::of($this->textRequest()->record()));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function stepsAbove(): array
    {
        return [BreadcrumbData::to($this->listTitle(), route("{$this->routeName()}.index"))];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function textHref(): string
    {
        return route("{$this->routeName()}.show", $this->routeValues());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function isShared(): bool
    {
        return ! $this->textRequest()->record()->isDraft();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function openPanelPage(): Option
    {
        $isPanel = in_array($this->panelLayout(), Reflector::of(static::class)->typeNames(), true);

        return Option::when($isPanel, static::class);
    }

    /**
     * The text as it was in the version the address names, which is only read, with the way to restore it.
     */
    private function versionText(): EditorTextData
    {
        $text = $this->textRequest()->record();
        $revision = $this->textRequest()->revision();
        $writer = $this->writerNameOf($text, $revision->actor_id);
        $previous = $text->findRevision($revision->number - 1);

        $restore = PageActionData::ofCommand(__('core.editor.actions.restore'), $this->commands()->restore, $text->id, [
            'revision' => $revision->id,
            'notice' => __('core.editor.actions.restored'),
        ]);

        $previousBody = $previous->map(static fn ($previous): string => $previous->writtenBody());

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
     * What the page's button does: it publishes a draft, or opens the change that waits; none for a text without either.
     *
     * @param  string  $id
     * @return Option<PageActionData>
     */
    private function primaryAction(string $id): Option
    {
        if ($this->isShared()) {
            return $this->pendingAction();
        }

        return new Some($this->publishAction($id));
    }

    /**
     * Ends the draft, so others find the text.
     */
    private function publishAction(string $id): PageActionData
    {
        return PageActionData::ofCommand(
            __('core.editor.actions.publish'),
            $this->commands()->publish,
            $id,
            ['notice' => __('core.editor.actions.published')],
        );
    }

    /**
     * The name of who wrote in the text: the journal for one that comes with it.
     */
    private function writerNameOf(WrittenText $text, string $writerId): string
    {
        if ($text->isShipped()) {
            return __('core.editor.journal');
        }

        return $this->names->nameOf($writerId);
    }

    /**
     * Who wrote in the text last; that only you see it while it is a draft.
     */
    private function authorLineOf(WrittenText $text, string $writerId): string
    {
        if ($text->isDraft()) {
            return __('core.editor.draft_line');
        }

        if ($text->isShipped()) {
            return __('core.editor.journal');
        }

        if ($writerId === $this->current->actor()->actorId()) {
            return __('core.editor.your_line');
        }

        return __('core.editor.author_line', ['name' => $this->names->nameOf($writerId)]);
    }
}
