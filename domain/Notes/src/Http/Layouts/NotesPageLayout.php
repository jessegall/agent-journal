<?php

declare(strict_types=1);

namespace Domain\Notes\Http\Layouts;

use App\Engine\Domains\Contracts\ListSource;
use App\Engine\Domains\ListQuery;
use App\Engine\Domains\QueryPlans\Attributes\ReadsWholeTable;
use App\Engine\Options\Option;
use App\Enums\Icon;
use App\Http\Data\CreationFormData;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\PageActionData;
use App\Http\Data\PageActionSetData;
use App\Http\Data\PageNoticeData;
use App\Http\Filters\ListFilterGroup;
use App\Http\Layouts\ListPageLayout;
use Domain\Notes\Commands\CreateNote\CreateNoteCommand;
use Domain\Notes\Events\NoteEvent;
use Domain\Notes\Http\NoteFieldBuilder;
use Domain\Notes\Models\Note;
use Domain\Projects\Contracts\ProjectFinder;
use Domain\Projects\Contracts\ProjectRecords;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Override;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;

/**
 * Every note by title: the list every notes page shows.
 *
 * @extends ListPageLayout<Note>
 */
#[ReadsWholeTable('it asks whether there is any note at all', ['notes'])]
abstract class NotesPageLayout extends ListPageLayout
{
    /**
     * The value of the address that holds the chosen project.
     */
    private const string PROJECT = 'project';

    /**
     * The value of the filter that leaves nothing out.
     */
    private const string ALL = 'all';

    #[Hidden, FromContainer(ProjectFinder::class)]
    public ProjectFinder $projects;

    #[Hidden, FromContainer(NoteFieldBuilder::class)]
    public NoteFieldBuilder $fields;

    /**
     * The heading of the notes page.
     */
    #[Override]
    final public function title(): string
    {
        return __('notes.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function query(): ListSource
    {
        return new ListQuery(Note::query()->withProject()->byTitle());
    }

    /**
     * The project the notes are kept with.
     */
    #[Override]
    final protected function filterGroups(): array
    {
        $choices = [
            self::ALL => __('notes.filters.list.label.all'),
            ...array_column($this->projects->choices(), 'label', 'value'),
        ];

        if (Note::query()->withoutProject()->exists()) {
            $choices[ProjectRecords::NO_PROJECT] = __('notes.project.none');
        }

        return [new ListFilterGroup(self::PROJECT, __('notes.fields.project'), $choices, self::filterByProject(...))];
    }

    /**
     * Keeps the notes of the chosen project, or those without one.
     *
     * @param  Builder<covariant Model>  $query
     * @param  string  $project
     */
    private static function filterByProject(Builder $query, string $project): void
    {
        match ($project) {
            self::ALL => null,
            ProjectRecords::NO_PROJECT => $query->scopes(['withoutProject']),
            default => $query->scopes(['forProject' => [$project]]),
        };
    }

    /**
     * The project a new note starts with: the one the list shows.
     *
     * @return Option<string>
     */
    private function shownProject(): Option
    {
        $project = $this->address->groupValue(self::PROJECT);
        $isProject = in_array($project, array_column($this->projects->choices(), 'value'), true);

        return Option::when($isProject, static fn (): string => $project);
    }

    /**
     * The notice shown while there are no notes.
     */
    #[Override]
    final protected function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::of(Icon::Note, __('notes.empty_notice.title'), __('notes.empty_notice.text'));
    }

    /**
     * The primary action: a new note.
     */
    #[Override]
    final protected function actions(): PageActionSetData
    {
        $primary = PageActionData::dialog(__('notes.actions.label'), DialogReferenceData::to(CreateNoteCommand::class));

        return PageActionSetData::withPrimary($primary);
    }

    /**
     * The dialog of a new note.
     */
    #[Override]
    final protected function creationForms(): array
    {
        $label = __('notes.actions.label');
        $fields = $this->fields->emptyFor($this->shownProject());

        return [
            CreationFormData::forCommand(CreateNoteCommand::class, $label, $fields, __('core.frontend.words.save')),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function listHref(): string
    {
        return route('notes.index');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function cardReloadSignals(): array
    {
        return [NoteEvent::class];
    }

    /**
     * The card for a new note; none on a page without notes, where a button stands in the middle.
     */
    #[Override]
    final protected function ways(): array
    {
        if (Note::query()->doesntExist()) {
            return [];
        }

        return parent::ways();
    }

    /**
     * What the card for the primary action says it does.
     */
    #[Override]
    final protected function wayLine(): string
    {
        return __('notes.empty_notice.text');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function countWords(int $count): string
    {
        return trans_choice('notes.landing.count', $count);
    }
    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function filterReloadSignals(): array
    {
        return [NoteEvent::class];
    }

}
