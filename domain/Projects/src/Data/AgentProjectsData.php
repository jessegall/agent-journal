<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use App\Http\Data\ReaderLineData;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The projects of an agent: those it holds, and those it can get.
 */
#[TypeScript]
final class AgentProjectsData extends JournalData
{
    /**
     * The line above the projects.
     */
    #[Computed]
    public string $line {
        get => __('projects.agent_projects.line');
    }

    /**
     * The label of the button that closes the dialog.
     */
    #[Computed]
    public string $closeLabel {
        get => __('projects.agent_projects.close_label');
    }

    /**
     * @param  string  $title
     * @param  list<ReaderLineData>  $projects
     */
    public function __construct(
        public readonly string $title,
        #[DataCollectionOf(ReaderLineData::class)]
        public readonly array $projects,
    ) {}
}
