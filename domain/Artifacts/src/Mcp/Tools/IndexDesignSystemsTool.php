<?php

declare(strict_types=1);

namespace Domain\Artifacts\Mcp\Tools;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Projects\Contracts\WorkingFolderReader;
use App\Mcp\Attributes\WholeOutput;
use App\Mcp\IndexTool;
use Closure;
use Domain\Artifacts\Dto\ChosenSystem;
use Domain\Artifacts\Dto\SystemInForce;
use Domain\Artifacts\Http\Filters\DesignSystemListFilter;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Support\DesignSystemsInForce;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * Lists the design systems a person chose somewhere, by title, with where each is the default.
 *
 * @extends IndexTool<Artifact>
 */
#[WholeOutput]
#[Name('design_systems_index')]
#[Description('artifacts.mcp.tools.design_systems_index.description')]
final class IndexDesignSystemsTool extends IndexTool
{
    /**
     * @var list<ChosenSystem>
     */
    private array $chosen = [];

    public function __construct(
        private readonly DesignSystemsInForce $systems,
        private readonly CurrentActor $current,
        private readonly WorkingFolderReader $folders,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function query(Request $request): Builder
    {
        $this->chosen = $this->systems->chosen();

        $ids = array_map(static fn (ChosenSystem $choice): string => $choice->found->system->id, $this->chosen);

        return Artifact::query()->whereKey(array_values(array_unique($ids)))->orderBy('title')->orderBy('id');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function pageFactsOf(Collection $records): array
    {
        $keys = array_merge(...array_map(self::projectKeysOf(...), $this->chosen));
        $names = $this->systems->projectNames($keys);
        $project = $this->folders->projectKeyOf($this->current->actor());
        $ofProject = $project->flatMap($this->chosenFor(...));
        $counting = $ofProject->isDefined() ? $ofProject : $this->chosenForJournal();
        $countingId = $counting->map(static fn (SystemInForce $found): string => $found->system->id);
        $facts = [];

        foreach ($records as $record) {
            $choices = array_values(array_filter(
                $this->chosen,
                static fn (ChosenSystem $choice): bool => $choice->found->system->id === $record->getKey(),
            ));

            $first = $choices[0]->found;
            $named = $this->namedChoice($record, $first, $countingId, $counting);

            $facts[$record->getKey()] = [
                'version' => $named->version,
                'defaultIn' => $this->placesOf($choices, $names),
                'countsForYou' => $countingId->isSameAs(new Some($record->getKey())),
                'rulesApproved' => $named->isApproved,
            ];
        }

        return $facts;
    }

    /**
     * The key of the project the choice is for, if it is for one.
     *
     * @param  ChosenSystem  $choice
     * @return list<string>
     */
    private static function projectKeysOf(ChosenSystem $choice): array
    {
        return $choice->project->map(static fn (string $key): array => [$key])->getOrElse([]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function itemOf(Model $record): array
    {
        return ['title' => $record->title];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function filterType(): string
    {
        return DesignSystemListFilter::class;
    }

    /**
     * The one chosen for the project; none when none holds there.
     *
     * @param  string  $projectKey
     * @return Option<SystemInForce>
     */
    private function chosenFor(string $projectKey): Option
    {
        return $this->firstOf(static fn (Option $project): bool => $project->isSameAs(new Some($projectKey)));
    }

    /**
     * The one chosen for the journal; none when none holds.
     *
     * @return Option<SystemInForce>
     */
    private function chosenForJournal(): Option
    {
        return $this->firstOf(static fn (Option $project): bool => $project->isEmpty());
    }

    /**
     * @param  Closure(Option<string>): bool  $isThere
     * @return Option<SystemInForce>
     */
    private function firstOf(Closure $isThere): Option
    {
        $choice = array_find($this->chosen, static fn (ChosenSystem $choice): bool => $isThere($choice->project));

        return $this->foundOf(Option::fromValue($choice));
    }

    /**
     * The journal and the projects of the choices.
     *
     * @param  list<ChosenSystem>  $choices
     * @param  array<string, string>  $names
     * @return list<string>
     */
    private function placesOf(array $choices, array $names): array
    {
        $places = [];

        foreach ($choices as $choice) {
            $places[] = $choice->project
                ->map(static fn (string $key): string => $names[$key] ?? $key)
                ->getOrCall($this->journalLabel(...));
        }

        sort($places);

        return $places;
    }

    /**
     * The words for a system that the journal ships.
     */
    private function journalLabel(): string
    {
        return __('artifacts.systems.journal');
    }

    /**
     * The system the record is named by.
     *
     * @param  Model  $record
     * @param  Option<string>  $countingId
     * @param  SystemInForce  $first
     * @param  Option<SystemInForce>  $counting
     * @return SystemInForce
     */
    private function namedChoice(
        Model $record,
        SystemInForce $first,
        Option $countingId = new None(),
        Option $counting = new None(),
    ): SystemInForce {
        if (! $countingId->isSameAs(new Some($record->getKey()))) {
            return $first;
        }

        return $counting->getOrElse($first);
    }

    /**
     * The system of the choice, when there is one.
     *
     * @param  Option<ChosenSystem>  $choice
     * @return Option<SystemInForce>
     */
    private function foundOf(Option $choice = new None()): Option
    {
        return $choice->map(static fn (ChosenSystem $chosen): SystemInForce => $chosen->found);
    }
}
