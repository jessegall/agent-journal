<?php

declare(strict_types=1);

namespace Domain\Sequences\Http\Pages\Sequences\Runs\Resolvers;

use App\Http\Pages\PageDataResolver;
use Domain\Sequences\Http\View\SequenceRunItem;
use Domain\Sequences\Models\SequenceRun;
use Illuminate\Container\Attributes\Scoped;
use Spatie\LaravelData\Optional;

/**
 * The run the Runs page's address asks for, as its row shows it; none on the list alone.
 *
 * @extends PageDataResolver<SequenceRunItem|Optional>
 */
#[Scoped]
final class SequenceRunItemResolver extends PageDataResolver
{
    public function __construct(private readonly SequenceRunResolver $requested) {}

    protected function resolveValue(): SequenceRunItem|Optional
    {
        $run = $this->requested->resolve();

        if ($run instanceof SequenceRun) {
            return SequenceRunItem::from($run);
        }

        return Optional::create();
    }
}
