<?php

declare(strict_types=1);

namespace App\Http\Pages\Profiles;

use App\Http\Components\Layout\LayoutTree;
use App\Http\Pages\Profiles\Index as ProfilesPageData;
use App\Web\Creation\Contracts\ContextPageBuilder;
use App\Web\Creation\SurfaceContext;

/**
 * The profiles the owner may read, by key, on the shared list recipe, with Nothing selected in its reader.
 */
final readonly class IndexBuilder implements ContextPageBuilder
{
    public function __construct(private ProfilesIndex $index) {}

    public function build(SurfaceContext $context): ProfilesPageData
    {
        return ProfilesPageData::build()->shown($this->content())->finish();
    }

    private function content(): LayoutTree
    {
        return $this->index->of('', []);
    }
}
