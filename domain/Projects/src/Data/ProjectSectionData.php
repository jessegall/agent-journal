<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use App\Http\Data\PageActionData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A section of a project's page: its title with how many it holds, the action or the switch in its head, a line that says
 * what it is about, and its rows.
 */
#[TypeScript]
final class ProjectSectionData extends JournalData
{
    /**
     * @param  string  $title
     * @param  int|Optional  $count
     * @param  PageActionData|Optional  $action
     * @param  ProjectSwitchData|Optional  $switch
     * @param  string|Optional  $text
     * @param  list<ProjectRowData>  $rows
     */
    public function __construct(
        public readonly string $title,
        public readonly int|Optional $count = new Optional(),
        public readonly PageActionData|Optional $action = new Optional(),
        public readonly ProjectSwitchData|Optional $switch = new Optional(),
        public readonly string|Optional $text = new Optional(),
        #[DataCollectionOf(ProjectRowData::class)]
        public readonly array $rows = [],
    ) {}
}
