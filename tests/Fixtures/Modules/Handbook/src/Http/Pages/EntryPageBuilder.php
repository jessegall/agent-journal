<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Handbook\Http\Pages;

use App\Connections\Layout\LayoutBodyData;
use App\Http\Components\Action\LayoutAction;
use App\Http\Components\Action\LayoutActionData;
use App\Http\Components\Body\LayoutBody;
use App\Http\Components\Box\Enums\BoxStyle;
use App\Http\Components\Box\LayoutBox;
use App\Http\Components\Collection\Enums\CollectionStyle;
use App\Http\Components\Collection\LayoutCollection;
use App\Http\Components\Collection\LayoutRowData;
use App\Http\Components\Component\Component;
use App\Http\Components\Notice\Enums\NoticeStyle;
use App\Http\Components\Notice\LayoutNotice;
use App\Http\Components\Publication\PublicationPage;
use App\Http\Components\Publication\PublicationTab;
use App\Http\Components\Text\Enums\TextStyle;
use App\Http\Components\Text\LayoutText;
use App\Reads\PageFormRequests;
use App\Web\Creation\Contracts\ContextPageBuilder;
use App\Web\Creation\SurfaceContext;
use Closure;
use Illuminate\Contracts\Auth\Guard;
use Tests\Fixtures\Modules\Handbook\Http\Requests\EntryRequest;
use Tests\Fixtures\Modules\Handbook\Support\HandbookEntries;
use Tests\Fixtures\Modules\Handbook\Values\HandbookEntry;

/**
 * A handbook entry as a publication: its title, edition and summary from the header read, then the chosen tab read
 * alone. Text renders a bounded slice of the entry's text safely, the same reader the page shows without tabs; and
 * References, while the entry shares them, shows one page of them from the window's cursor, with no text read.
 */
final readonly class EntryPageBuilder implements ContextPageBuilder
{
    private const int TEXT_BYTE_LIMIT = 16384;

    private const int REFERENCE_PAGE_SIZE = 50;

    public function __construct(
        private PageFormRequests $requests,
        private HandbookEntries $entries,
        private Guard $auth,
    ) {}

    public function build(SurfaceContext $context): EntryPageData
    {
        $visit = $context->visit();
        $request = $this->requests->forVisit(EntryRequest::class, $visit);
        $ownerId = (string) $this->auth->id();
        $entry = $this->entries->visibleTo($ownerId, $request->entryNumber());
        $text = fn () => LayoutBodyData::fromMarkdown($this->entries->textSlice($entry, self::TEXT_BYTE_LIMIT));

        $layout = PublicationPage::build()
            ->title($entry->title)
            ->metadata(
                [LayoutText::build()->key('edition')->text($entry->edition)->style(TextStyle::Muted)->finish()],
            )
            ->summary($entry->summary)
            ->body($text)
            ->tabs($this->tabsOf($entry, $request, $text))
            ->finish()->layout($request->chosenTab());

        return EntryPageData::build()->shown($layout)->finish();
    }

    /**
     * @param  Closure(): LayoutBodyData  $text
     * @return list<PublicationTab>
     */
    private function tabsOf(HandbookEntry $entry, EntryRequest $request, Closure $text): array
    {
        if (! $entry->hasTabs) {
            return [];
        }

        $tabs = [
            PublicationTab::deferred('text', 'Text', fn () => LayoutBody::from(['key' => 'text', 'body' => $text()])),
        ];

        if ($entry->sharesReferences) {
            $tabs[] = PublicationTab::deferred('references', 'References', fn () => $this->referencesOf($entry, $request));
        }

        return $tabs;
    }

    /**
     * One page of the entry's references from the window's cursor, each linking to its own entry, and a link to the
     * next page while there is one; a notice when there are none.
     */
    private function referencesOf(HandbookEntry $entry, EntryRequest $request): Component
    {
        $cursor = $request->cursor();
        $page = $this->entries->referencePage($entry, $cursor, self::REFERENCE_PAGE_SIZE);

        if ($page === [] && $cursor === 0) {
            return LayoutNotice::build()
                ->key('references')
                ->style(NoticeStyle::Neutral)
                ->title('No references.')
                ->finish();
        }

        $parts = [LayoutCollection::build()
            ->key('references')
            ->style(CollectionStyle::List)
            ->rows(
                array_map(
                    fn (HandbookEntry $reference) => LayoutRowData::build()
                        ->key((string) $reference->number)
                        ->label($reference->title)
                        ->value($reference->edition)
                        ->href("/handbook/entries/{$reference->number}")
                        ->finish(),
                    $page,
                ),
            )
            ->finish()];

        $next = $cursor + self::REFERENCE_PAGE_SIZE;

        if ($next < $this->entries->referenceCount($entry)) {
            $nextPage = LayoutActionData::build()->query(['cursor' => (string) $next])->finish();
            $parts[] = LayoutAction::build()
                ->key('next')
                ->label('Next page')
                ->action($nextPage)
                ->finish();
        }

        return LayoutBox::build()
            ->key('references-page')
            ->style(BoxStyle::Stack)
            ->children(...$parts)
            ->finish();
    }
}
