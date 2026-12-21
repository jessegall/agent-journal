<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use App\Http\Data\PageActionData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What goes between a place of a project's files and the place under it: the actions that move files, and when files
 * last went.
 */
#[TypeScript]
final class ProjectMovesData extends JournalData
{
    /**
     * @param  string|Optional  $line
     * @param  list<PageActionData>  $actions
     */
    public function __construct(
        public readonly string|Optional $line = new Optional(),
        #[DataCollectionOf(PageActionData::class)]
        public readonly array $actions = [],
    ) {}
}
