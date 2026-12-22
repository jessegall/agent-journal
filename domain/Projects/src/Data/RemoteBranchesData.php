<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The branches of the remote a new project is cloned from, its default branch first, or why they could not be read.
 */
#[TypeScript]
final class RemoteBranchesData extends JournalData
{
    /**
     * @param  string  $remote
     * @param  list<string>  $branches
     * @param  Option<string>  $failure
     */
    public function __construct(
        public readonly string $remote,
        public readonly array $branches,
        public readonly Option $failure,
    ) {}
}
