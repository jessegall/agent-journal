<?php

declare(strict_types=1);

namespace Domain\Chat\Dtos;

use App\Agents\Concerns\IncludesAgentStartConfiguration;
use App\Agents\Data\AgentProjectChoiceData;
use App\Agents\Dtos\AgentStart;
use App\Agents\Dtos\AgentStartConfiguration;
use App\Bus\Support\Validation\ValidationOnRead;
use App\Data\Attributes\Rules\ChosenFrom;
use App\Data\Attributes\Rules\DistinctList;
use App\Data\Casts\LowercaseCast;
use Domain\Chat\Enums\NumberedName;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\WithoutValidation;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\RequiredWith;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Dto;

#[ValidationOnRead]
final class StartAgentChatInput extends Dto
{
    use IncludesAgentStartConfiguration;

    public const int TITLE_CHARACTER_LIMIT = 120;

    /**
     * @param  list<AgentProjectChoiceData>  $projects
     */
    public function __construct(
        #[Hidden, WithoutValidation]
        public readonly AgentStartConfiguration $configuration,
        #[DataCollectionOf(AgentProjectChoiceData::class), Max(20), DistinctList('projectId')]
        public readonly array $projects = [],
        #[Ulid, WithCast(LowercaseCast::class), RequiredWith('projects'), ChosenFrom('projects', 'projectId')]
        public readonly string|null $mainProjectId = null,
        #[Max(self::TITLE_CHARACTER_LIMIT)]
        public readonly string|null $title = null,
    ) {}

    /** @return array<string, mixed> */
    public static function rules(): array
    {
        return AgentStartConfiguration::getValidationRules([]);
    }

    public function numberedAgent(int $number): AgentStart
    {
        return AgentStart::from([
            'name' => NumberedName::Agent->withNumber($number),
            'number' => $number,
            'configuration' => $this->configuration,
            'projects' => $this->projects,
            'mainProjectId' => $this->mainProjectId,
        ]);
    }
}
