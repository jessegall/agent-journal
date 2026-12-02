<?php

declare(strict_types=1);

namespace Domain\Sequences\Resolvers;

use App\Http\Pages\Resolver;
use Domain\Sequences\Http\View\SequenceRunRow;
use Domain\Sequences\Models\SequenceRun;

/**
 * The run the Runs page's address asks for, as its row shows it; none on the list alone.
 *
 * @extends Resolver<SequenceRunRow|null>
 */
final class ShownSequenceRunResolver extends Resolver
{
    public function __construct(private readonly AskedSequenceRunResolver $asked) {}

    public function resolve(): SequenceRunRow|null
    {
        $run = $this->asked->resolve();

        if ($run instanceof SequenceRun) {
            return SequenceRunRow::fromRun($run);
        }

        return null;
    }
}
