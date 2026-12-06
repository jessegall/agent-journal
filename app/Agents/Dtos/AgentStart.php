<?php

declare(strict_types=1);

namespace App\Agents\Dtos;

use App\Agents\Data\AgentProjectChoiceData;
use App\Agents\Data\AgentProjectSetData;
use App\Bus\Support\Validation\ValidationOnRead;
use App\Data\Attributes\Rules\ChosenFrom;
use App\Data\Attributes\Rules\DistinctList;
use App\Data\Casts\LowercaseCast;
use App\Drivers\DriverKey;
use App\Profiles\ProfileKey;
use App\Sessions\Dtos\SessionRuntime;
use Spatie\LaravelData\Attributes\DataCollectionOf;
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
        #[Required, Max(64)]
        public readonly DriverKey $driver,
        #[Required, Ulid, WithCast(LowercaseCast::class)]
        public readonly string $accountId,
        #[Required, Max(128)]
        public readonly string $model,
        #[Required, Max(32)]
        public readonly string $effort,
        #[Required, Max(100)]
        public readonly ProfileKey $profileKey,
        #[DataCollectionOf(AgentProjectChoiceData::class), Max(20), DistinctList('projectId')]
        public readonly array $projects = [],
        #[Ulid, WithCast(LowercaseCast::class), RequiredWith('projects'), ChosenFrom('projects', 'projectId')]
        public readonly string|null $mainProjectId = null,
    ) {}

    public function sessionRuntime(): SessionRuntime
    {
        return new SessionRuntime($this->driver, $this->accountId, $this->model, $this->effort);
    }

    public function projectSet(): AgentProjectSetData
    {
        return new AgentProjectSetData($this->projects, $this->mainProjectId);
    }
}
