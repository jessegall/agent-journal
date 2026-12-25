<?php

declare(strict_types=1);

namespace App\Http\Layouts;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Engine\Reflection\Reflector;
use App\Http\AppContext\BreadcrumbData;
use App\Http\Attributes\DataResolver;
use App\Http\Data\EditorTextData;
use App\Http\Data\PageActionData;
use App\Http\Data\ReaderTitleExtensionData;
use App\Http\Data\TextWordsOfferData;
use App\Http\Dto\EditorCommandSet;
use App\Http\Requests\WrittenTextRequest;
use App\Http\Support\EditorTextReader;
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
    #[Hidden, FromContainer(EditorTextReader::class)]
    public EditorTextReader $texts;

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
     * Whether the user can write in the text: it is not locked, and does not show a change of another one.
     */
    private function isWritable(): bool
    {
        return ! $this->isLocked() && $this->changedText()->isEmpty();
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
        $text = $this->textRequest()->record();

        if ($this->textRequest()->namesRevision()) {
            return $this->texts->versionOf($text, $this->textRequest()->revision(), $this->commands()->restore);
        }

        $changedText = $this->changedText();
        $saveCommand = Option::when($this->isWritable(), $this->commands()->update);
        $action = $this->primaryAction($text->id);

        return $this->texts->newestOf($text, $this->placeholders(), $saveCommand, $action, $changedText);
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
}
