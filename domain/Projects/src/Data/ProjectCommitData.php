<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The branch and the short commit the files of a place were taken from.
 */
#[TypeScript]
final class ProjectCommitData extends JournalData
{
    /**
     * @param  string  $branch
     * @param  Option<string>  $commit  none for a repository that has none yet
     */
    public function __construct(
        public readonly string $branch,
        public readonly Option $commit,
    ) {}
}
