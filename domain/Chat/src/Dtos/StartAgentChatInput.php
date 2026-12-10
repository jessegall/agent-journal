<?php

declare(strict_types=1);

namespace Domain\Chat\Dtos;

use App\Agents\Data\AgentProjectChoiceData;
use App\Agents\Dtos\AgentStart;
use App\Bus\Support\Validation\ValidationOnRead;
use App\Data\Attributes\Rules\DistinctList;
use App\Data\Attributes\Rules\SelectedFrom;
use App\Data\Casts\LowercaseCast;
use App\Drivers\DriverKey;
use App\Sessions\Support\StartProfileKey;
use Domain\Chat\Enums\NumberedName;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Required;
use Spatie\LaravelData\Attributes\Validation\RequiredWith;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Dto;

#[ValidationOnRead]
final class StartAgentChatInput extends Dto
{
    public const int TITLE_CHARACTER_LIMIT = 120;

    /**
     * @param  list<AgentProjectChoiceData>  $projects
     */
    public function __construct(
        #[Required, Max(64)]
        public readonly DriverKey $driver,
        #[Required, Ulid, WithCast(LowercaseCast::class)]
        public readonly string $accountId,
        #[Required, Max(128)]
        public readonly string $model,
        #[Required, Max(32)]
        public readonly string $effort,
        #[Max(100)]
        public readonly StartProfileKey|null $profileKey = null,
        #[DataCollectionOf(AgentProjectChoiceData::class), Max(20), DistinctList('projectId')]
        public readonly array $projects = [],
        #[Ulid, WithCast(LowercaseCast::class), RequiredWith('projects'), SelectedFrom('projects', 'projectId')]
        public readonly string|null $mainProjectId = null,
        #[Max(self::TITLE_CHARACTER_LIMIT)]
        public readonly string|null $title = null,
    ) {}

    public function numberedAgent(int $number): AgentStart
    {
        return AgentStart::from([
            'name' => NumberedName::Agent->withNumber($number),
            'number' => $number,
            'configuration' => [
                'driver' => $this->driver,
                'accountId' => $this->accountId,
                'model' => $this->model,
                'effort' => $this->effort,
            ],
            'profileKey' => $this->profileKey,
            'projects' => $this->projects,
            'mainProjectId' => $this->mainProjectId,
        ]);
    }
}
