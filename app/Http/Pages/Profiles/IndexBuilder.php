<?php

declare(strict_types=1);

namespace App\Http\Pages\Profiles;

use App\Http\Pages\Profiles\Index as ProfilesPageData;
use App\Web\Creation\SurfaceContext;

use App\Http\Pages\Profiles\ProfilesIndex;
use App\Support\Layout\DeclaredLayoutData;
use App\Web\Creation\Contracts\ContextPageBuilder;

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

    private function content(): DeclaredLayoutData
    {
        return $this->index->of('', []);
    }
}
