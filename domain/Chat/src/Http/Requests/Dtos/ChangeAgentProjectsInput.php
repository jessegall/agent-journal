<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Requests\Dtos;

use App\Agents\Data\AgentProjectChoiceData;
use App\Agents\Data\AgentProjectSetData;
use App\Deprecated\Data\Attributes\Rules\DistinctList;
use App\Deprecated\Data\Attributes\Rules\SelectedFrom;
use App\Deprecated\Data\Casts\LowercaseCast;
use App\Deprecated\Projects\Commands\ChangeAgentProjects\ChangeAgentProjectsCommand;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Attributes\Validation\RequiredWith;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Dto;

/**
 * @deprecated
 */
final class ChangeAgentProjectsInput extends Dto
{
    /**
     * @param  list<AgentProjectChoiceData>  $projects
     */
    public function __construct(
        #[Min(0)]
        public readonly int $readAtRevision,
        #[DataCollectionOf(AgentProjectChoiceData::class), Max(20), DistinctList('projectId')]
        public readonly array $projects = [],
        #[Ulid, WithCast(LowercaseCast::class), RequiredWith('projects'), SelectedFrom('projects', 'projectId')]
        public readonly string|null $mainProjectId = null,
    ) {}

    public function command(string $agentId): ChangeAgentProjectsCommand
    {
        $set = new AgentProjectSetData($this->projects, $this->mainProjectId);

        return new ChangeAgentProjectsCommand($agentId, readAtRevision: $this->readAtRevision, projects: $set);
    }
}
