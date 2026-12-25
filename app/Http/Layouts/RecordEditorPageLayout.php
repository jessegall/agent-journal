<?php

declare(strict_types=1);

namespace App\Http\Layouts;

use App\Engine\Domains\Contracts\WrittenText;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Engine\Reflection\Reflector;
use App\Http\AppContext\BreadcrumbData;
use App\Http\Data\EditorTextData;
use App\Http\Data\PageActionData;
use App\Http\Data\TextWordsOfferData;
use App\Http\Dto\EditorCommandSet;
use App\Http\Requests\WrittenTextRequest;
use App\Http\Support\EditorTextReader;
use App\Http\Support\TextWordsOfferReader;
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
    final protected function textOf(): EditorTextData
    {
        $text = $this->textRequest()->record();

        if ($this->textRequest()->namesRevision()) {
            return $this->texts->versionOf($text, $this->textRequest()->revision(), $this->commands()->restore);
        }

        $saveCommand = Option::when(! $this->isLocked(), $this->commands()->update);

        return $this->texts->newestOf($text, $saveCommand, $this->placeholders(), $this->primaryAction($text->id));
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
