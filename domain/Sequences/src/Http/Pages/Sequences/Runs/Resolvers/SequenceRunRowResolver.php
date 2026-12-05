<?php

declare(strict_types=1);

namespace Domain\Sequences\Http\Pages\Sequences\Runs\Resolvers;

use App\Http\Pages\Resolver;
use Domain\Sequences\Http\View\SequenceRunRow;
use Domain\Sequences\Models\SequenceRun;
use Spatie\LaravelData\Optional;

/**
 * The run the Runs page's address asks for, as its row shows it; none on the list alone.
 *
 * @extends Resolver<SequenceRunRow|Optional>
 */
final class SequenceRunRowResolver extends Resolver
{
    public function __construct(private readonly SequenceRunResolver $requested) {}

    public function resolve(): SequenceRunRow|Optional
    {
        $run = $this->requested->resolve();

        if ($run instanceof SequenceRun) {
            return SequenceRunRow::from($run);
        }

        return Optional::create();
    }
}
