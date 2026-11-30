<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages\Documents;

use App\Http\Components\Action\Enums\ActionStyle;
use App\Http\Components\Action\LayoutAction;
use App\Http\Components\Action\LayoutActionData;
use App\Http\Components\Collection\LayoutRowData;
use App\Http\Components\Component\Component;
use App\Http\Components\Detail\LayoutBackData;
use App\Http\Components\Field\Enums\FieldStyle;
use App\Http\Components\Field\LayoutField;
use App\Http\Components\Field\LayoutFieldData;
use App\Http\Components\Form\LayoutFormData;
use App\Http\Components\Layout\Contracts\ProjectField;
use App\Http\Components\Layout\Contracts\ProjectRowLabel;
use App\Http\Components\Layout\LayoutTree;
use App\Http\Components\List\EmptyListState;
use App\Http\Components\List\ListPage;
use App\Http\Components\List\ListPaging;
use App\Http\Pages\CreationDialog;
use App\Http\Pages\Page;
use App\Navigation\Contracts\DraftProducers;
use App\Navigation\Contracts\RecordMenus;
use App\Settings\Enums\ActionMethod;
use App\Values\ProjectOwner;
use Domain\Documents\Data\DocumentFilters;
use Domain\Documents\Data\PublicationCard;
use Domain\Documents\Data\PublicationList;
use Domain\Documents\DocumentsDomain;
use Domain\Documents\Enums\AttentionFilter;
use Domain\Documents\Enums\LibraryTypeFilter;
use Spatie\LaravelData\Optional;

/**
 * The library on the shared list recipe: who sees its records, the search, the type and attention choices, its records
 * by number, paging and a dialog to file a document or a report. An empty library says whether the search or a fresh
 * journal is why.
 */
final readonly class DocumentsIndex extends Page
{
    public function __construct(
        private RecordMenus $menus,
        private DraftProducers $producers,
        private ProjectField $projectField,
        private ProjectRowLabel $projectLabel,
    ) {}

    public function of(
        DocumentFilters $filters,
        LibraryTypeFilter $type,
        PublicationList|null $documents,
        PublicationList|null $reports,
        Component ...$reader,
    ): LayoutTree {
        $rows = [];

        if ($documents !== null) {
            $rows = $this->rowsOf($documents, 'doc', 'docs', true);
        }

        if ($reports !== null) {
            $rows = [
                ...$rows,
                ...$this->rowsOf($reports, 'report', 'reports', false),
            ];
        }

        $page = ListPage::build()
            ->title('Documents')
            ->rows($rows, static fn (LayoutRowData $row): LayoutRowData => $row)
            ->empty($this->emptyFor($filters))
            ->searching(
                'Search documents',
                LayoutFieldData::build()
                    ->name('query')
                    ->value($filters->searchWords()->getOrElse(''))
                    ->clears(['after', 'page'])
                    ->finish(),
            )
            ->creatingWith($this->creation('doc', 'New document'), $this->creation('report', 'New report'))
            ->withReader(LayoutBackData::build()->href('/documents')->label('Documents')->finish(), ...$reader);

        if ($type === LibraryTypeFilter::All) {
            return $page->finish();
        }

        return $page->paged(ListPaging::build()
            ->after($this->nextOf($documents ?? $reports))
            ->isAppend($filters->after !== null)
            ->finish())->finish();
    }

    /**
     * @return list<LayoutRowData>
     */
    private function rowsOf(PublicationList $list, string $label, string $path, bool $hasMenu): array
    {
        return array_map(fn (PublicationCard $card) => LayoutRowData::build()
            ->key($card->id)
            ->label("{$label} {$card->number} · {$card->title}")
            ->value($card->attention->value)
            ->detail($card->summaryLine())
            ->href("/documents/{$path}/{$card->number}")
            ->trailing($this->projectLabel->partsFor(ProjectOwner::fromKey($card->ownerKey)))
            ->menu(
                $hasMenu
                ? $this->menus->onRecord(DocumentsDomain::DOCUMENT_ACTIONS, $card->number)
                : Optional::create(),
            )
            ->finish(), $list->rows);
    }

    private function nextOf(PublicationList|null $list): string|null
    {
        return $list?->next;
    }

    /**
     * The empty state: a search or attention filter that matched nothing offers to clear it; a fresh library offers to
     * file its first document.
     */
    private function emptyFor(DocumentFilters $filters): EmptyListState
    {
        if ($filters->searches() || $filters->attention !== AttentionFilter::Active) {
            return $this->nothingMatches(
                $filters->searchWords()->map(fn (string $words) => "Nothing matches \"{$words}\".")
                    ->getOrElse('Nothing matches this filter.'),
                'Clear search',
                ['query' => '', 'attention' => AttentionFilter::Active->value, 'after' => ''],
            );
        }

        return EmptyListState::build()
            ->title('No documents yet')
            ->detail('Designs, plans and notes that you and the agents write are kept here.')
            ->icon('docs')
            ->actions([$this->creation('doc', 'New document', 'first', ActionStyle::Primary)])
            ->fillsPage(true)
            ->finish();
    }

    /**
     * A dialog that files a document or a report from its Title, One line about it and Text, under All projects with
     * the project it goes to (Global too for a document), sent to the registered create action of its type.
     */
    private function creation(
        string $type,
        string $label,
        string $key = 'create',
        ActionStyle $openerStyle = ActionStyle::Bordered,
    ): Component {
        $route = $type === 'doc' ? 'documents.create-document' : 'documents.create-report';
        $guidedNoun = $this->guidedNounOf($type);

        $creation = CreationDialog::build()
            ->key("{$key}-{$type}")
            ->title($label)
            ->confirmation($type === 'doc' ? 'Document filed' : 'Report filed')
            ->sendLabel($type === 'doc' ? 'Create document' : 'Create report')
            ->guidedNoun($guidedNoun)
            ->waysInHeader($key === 'create')
            ->finish();

        return $this->creationDialog(
            $creation,
            LayoutAction::build()
                ->key('open')
                ->label($label)
                ->action(LayoutActionData::build()->query([])->finish())
                ->style($openerStyle)
                ->finish(),
            LayoutFormData::build()->method(ActionMethod::Post)->href(route($route, [], false))->finish(),
            [
                LayoutField::build()
                    ->key('title')
                    ->label('Title')
                    ->field(LayoutFieldData::build()->name('title')->finish())
                    ->style(FieldStyle::Text)
                    ->finish(),
                LayoutField::build()
                    ->key('abstract')
                    ->label('One line about it')
                    ->field(LayoutFieldData::build()->name('abstract')->finish())
                    ->style(FieldStyle::Text)
                    ->finish(),
                LayoutField::build()
                    ->key('body')
                    ->label('Text')
                    ->field(LayoutFieldData::build()->name('body')->finish())
                    ->style(FieldStyle::Area)
                    ->finish(),
                ...($type === 'doc' ? $this->projectField->forProjectOrGlobal() : $this->projectField->forProject()),
            ],
        );
    }

    /**
     * Guided entry for a document when a draft producer is registered for documents; a report is never drafted.
     */
    private function guidedNounOf(string $type): string|Optional
    {
        if ($type === 'doc' && $this->producers->offersGuided('document')) {
            return 'document';
        }

        return Optional::create();
    }
}
