<?php

declare(strict_types=1);

namespace Domain\Notes\Mcp\Tools;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Options\Option;
use App\Engine\Records\Enums\OwnerGroup;
use App\Mcp\IndexTool;
use Domain\Notes\Exceptions\NoteRefused;
use Domain\Notes\Http\Filters\NoteListFilter;
use Domain\Notes\Models\Note;
use Domain\Notes\Support\NoteProjectFinder;
use Domain\Projects\Contracts\WorkingProjectReader;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * Lists the notes of a project.
 *
 * @extends IndexTool<Note>
 */
#[Name('notes_index')]
#[Description('notes.mcp.tools.index.description')]
final class IndexNotesTool extends IndexTool
{
    /**
     * {@inheritDoc}
     */
    protected bool $namesOwner = true;

    public function __construct(
        private readonly CurrentActor $current,
        private readonly NoteProjectFinder $projects,
        private readonly WorkingProjectReader $workingProjects,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function arguments(JsonSchema $schema): array
    {
        return ['project' => $schema->string()->description(__('notes.mcp.tools.index.project.description'))];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function ownerGroups(): array
    {
        return OwnerGroup::WITHOUT_PROJECT;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function query(Request $request): Builder
    {
        $notes = Note::query()->withProject()->byTitle();
        $isWithoutProject = $request->string('filter')->toString() === NoteListFilter::WithoutProject->value;

        if ($isWithoutProject && $request->filled('project')) {
            throw NoteRefused::filterAgainstProject();
        }

        if (! $isWithoutProject && ! $request->has('number')) {
            foreach ($this->projectIn($request) as $projectId) {
                $notes->forProject($projectId);
            }
        }

        return $notes;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function itemOf(Model $record): array
    {
        return [
            'title' => $record->title,
            'project' => $record->projectName(),
            'line' => $record->firstLine(),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function detailsOf(Model $record): array
    {
        return ['text' => $record->text];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function filterType(): string
    {
        return NoteListFilter::class;
    }

    /**
     * The id of the project the request names, or of the one the agent works in; none lists the notes of every project.
     *
     * @param  Request  $request
     * @return Option<string>
     */
    private function projectIn(Request $request): Option
    {
        return Option::fromValue($request->string('project')->toString())
            ->map($this->projects->named(...))
            ->orElse($this->workingProjects->projectOf($this->current->actor()->actorId()));
    }
}
