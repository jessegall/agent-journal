<?php

declare(strict_types=1);

namespace Domain\Sequences\Http\Pages\Sequences;

use App\Web\Creation\SurfaceContext;
use Domain\Sequences\Http\Pages\Sequences\Index as SequenceIndexPageData;

use App\Http\Components\Layout\LayoutTree;
use App\Web\Creation\Contracts\ContextPageBuilder;
use Domain\Sequences\Http\Pages\Sequences\SequencesIndex;

/**
 * The Sequences page with nothing chosen: the stored sequences and Nothing selected.
 */
final readonly class IndexBuilder implements ContextPageBuilder
{
    public function __construct(private SequencesIndex $index) {}

    public function build(SurfaceContext $context): SequenceIndexPageData
    {
        return SequenceIndexPageData::build()->shown($this->content())->finish();
    }

    private function content(): LayoutTree
    {
        return $this->index->of('', []);
    }
}
