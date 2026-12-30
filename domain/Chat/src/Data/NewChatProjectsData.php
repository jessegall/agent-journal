<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The projects a new chat can work in, with the repositories they open.
 */
#[TypeScript]
final class NewChatProjectsData extends JournalData
{
    /**
     * @param  list<ProjectChoiceData>  $projects
     * @param  list<StartRepositoryData>  $repositories  the repository each project opens, of those that open one
     */
    public function __construct(
        #[DataCollectionOf(ProjectChoiceData::class)]
        public readonly array $projects,
        #[DataCollectionOf(StartRepositoryData::class)]
        public readonly array $repositories,
    ) {}
}
