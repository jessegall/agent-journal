<?php

declare(strict_types=1);

namespace Domain\Sequences\Http\View;

use App\Http\Pages\Attributes\Resolver;
use Domain\Sequences\Resolvers\SequenceRunListResolver;
use Domain\Sequences\Resolvers\ShownSequenceRunResolver;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Runs page: a caller who may read every owner's runs sees a page of the chosen actor's runs, the first actor's
 * when none was chosen, with the run asked for beside it; anyone else reads only the run asked for. A run or list the
 * caller may not read is not found.
 */
#[TypeScript]
final class SequenceRunsPage extends Data
{
    public function __construct(
        #[Resolver(SequenceRunListResolver::class)]
        public readonly SequenceRunList|null $list,
        #[Resolver(ShownSequenceRunResolver::class)]
        public readonly SequenceRunRow|null $run,
    ) {}
}
