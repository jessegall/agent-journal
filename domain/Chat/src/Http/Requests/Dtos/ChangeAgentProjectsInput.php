<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Requests\Dtos;

use App\Agents\Dtos\AgentProjectChoice;
use App\Agents\Dtos\AgentProjectSet;
use App\Data\Casts\LowercaseCast;
use App\Projects\Commands\ChangeAgentProjects\ChangeAgentProjectsCommand;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Dto;

final class ChangeAgentProjectsInput extends Dto
{
    /**
     * @param  list<AgentProjectChoice>  $projects
     */
    public function __construct(
        #[Min(0)]
        public readonly int $readAtRevision,
        #[DataCollectionOf(AgentProjectChoice::class), Max(20)]
        public readonly array $projects = [],
        #[Ulid, WithCast(LowercaseCast::class)]
        public readonly string|null $mainProjectId = null,
    ) {}

    public function command(string $agentId): ChangeAgentProjectsCommand
    {
        $set = new AgentProjectSet($this->projects, $this->mainProjectId);

        return new ChangeAgentProjectsCommand($agentId, $this->readAtRevision, $set);
    }
}
