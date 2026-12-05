<?php

declare(strict_types=1);

namespace Domain\Sequences\Http\Pages\Sequences\Runs\Resolvers;

use App\Http\Pages\Resolver;
use Domain\Sequences\Http\View\SequenceRunItem;
use Domain\Sequences\Models\SequenceRun;
use Spatie\LaravelData\Optional;

/**
 * The run the Runs page's address asks for, as its row shows it; none on the list alone.
 *
 * @extends Resolver<SequenceRunItem|Optional>
 */
final class SequenceRunItemResolver extends Resolver
{
    public function __construct(private readonly SequenceRunResolver $requested) {}

    public function resolve(): SequenceRunItem|Optional
    {
        $run = $this->requested->resolve();

        if ($run instanceof SequenceRun) {
            return SequenceRunItem::from($run);
        }

        return Optional::create();
    }
}
