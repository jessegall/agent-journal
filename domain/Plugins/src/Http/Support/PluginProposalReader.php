<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Support;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Actors\JournalOwners;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Option;
use Domain\Chat\ChatDomain;
use Domain\Plugins\Data\PluginProposalCardData;
use Domain\Plugins\Models\PluginProposal;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\ProjectFilters;
use Illuminate\Support\Collection;

/**
 * Reads the plugins agents proposed, with what the viewer can do about each.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class PluginProposalReader
{
    public function __construct(
        private ProjectsApi $projects,
        private JournalOwners $owners,
        private CurrentActor $current,
    ) {}

    /**
     * The cards of the proposals, by their id.
     *
     * @param  list<string>  $proposalIds
     * @return array<string, PluginProposalCardData>
     */
    public function cardsOf(array $proposalIds): array
    {
        $proposals = PluginProposal::query()->with('release.root')->findMany($proposalIds);
        $projects = $this->projectsOf($proposals);
        $isOwner = $this->owners->includes($this->current->actor());
        $cards = [];

        foreach ($proposals as $proposal) {
            $project = $proposal->project_id
                ->flatMap(static fn (string $id): Option => Option::fromValue($projects->get($id)));

            $standing = ProposalStanding::of($proposal, $isOwner, $project);

            $cards[$proposal->id] = PluginProposalCardData::ofStanding($standing);
        }

        return $cards;
    }

    /**
     * The projects the plugins are for, by their id, with the folders they can work in.
     *
     * @param  Collection<int, PluginProposal>  $proposals
     * @return Collection<string, ProjectContract>
     */
    private function projectsOf(Collection $proposals): Collection
    {
        $projectIds = [];

        foreach ($proposals as $proposal) {
            array_push($projectIds, ...$proposal->project_id);
        }

        if ($projectIds === []) {
            return new Collection();
        }

        $filters = ProjectFilters::all()->only($projectIds)->withOpenCheckouts()->withConnection();

        return $this->projects->findMany($filters)
            ->keyBy(static fn (ProjectContract $project): string => $project->id);
    }
}
