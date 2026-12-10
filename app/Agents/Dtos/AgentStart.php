<?php

declare(strict_types=1);

namespace App\Agents\Dtos;

use App\Agents\Concerns\IncludesAgentStartConfiguration;
use App\Agents\Data\AgentProjectChoiceData;
use App\Agents\Data\AgentProjectSetData;
use App\Bus\Support\Validation\ValidationOnRead;
use App\Data\Attributes\Rules\DistinctList;
use App\Data\Attributes\Rules\SelectedFrom;
use App\Data\Casts\LowercaseCast;
use App\Sessions\Dtos\SessionOptions;
use App\Sessions\Support\StartProfileKey;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Required;
use Spatie\LaravelData\Attributes\Validation\RequiredWith;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Dto;

/**
 * What an agent is started with, by the start page and by a dispatch alike: its name, the driver and account it runs on,
 * the model and effort chosen and the profile it uses. Made from the start form or a dispatch, it checks its own rules.
 */
#[ValidationOnRead]
final class AgentStart extends Dto
{
    use IncludesAgentStartConfiguration;

    /**
     * The most characters an agent's name holds.
     */
    public const int NAME_CHARACTER_LIMIT = 80;

    /**
     * @param  list<AgentProjectChoiceData>  $projects
     */
    public function __construct(
        #[Required, Max(self::NAME_CHARACTER_LIMIT)]
        public readonly string $name,
        #[Hidden]
        public readonly AgentStartConfiguration $configuration,
        #[Max(100)]
        public readonly StartProfileKey|null $profileKey = null,
        #[DataCollectionOf(AgentProjectChoiceData::class), Max(20), DistinctList('projectId')]
        public readonly array $projects = [],
        #[Ulid, WithCast(LowercaseCast::class), RequiredWith('projects'), SelectedFrom('projects', 'projectId')]
        public readonly string|null $mainProjectId = null,
        public readonly int|null $number = null,
    ) {}

    public function sessionOptions(): SessionOptions
    {
        return new SessionOptions($this->driver, $this->accountId, $this->model, $this->effort);
    }

    public function projectSet(): AgentProjectSetData
    {
        return new AgentProjectSetData($this->projects, $this->mainProjectId);
    }
}
