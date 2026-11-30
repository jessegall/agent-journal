<?php

declare(strict_types=1);

namespace App\Http\Pages\Profiles;

use App\Http\Pages\Profiles\Show as ProfilePageData;
use App\Web\Creation\SurfaceContext;

use App\Http\Pages\Profiles\ProfilesIndex;
use App\Http\Pages\Profiles\ProfilesShow;
use App\Http\Requests\Profiles\ProfilePageRequest;
use App\Reads\PageFormRequests;
use App\Support\Layout\DeclaredLayoutData;
use App\Web\Creation\Contracts\ContextPageBuilder;
use Illuminate\Http\Request;

/**
 * One profile's read-only reader, named by its key, beside the profiles list.
 */
final readonly class ShowBuilder implements ContextPageBuilder
{
    public function __construct(
        private PageFormRequests $requests,
        private ProfilesIndex $index,
        private ProfilesShow $reader,
    ) {}

    public function build(SurfaceContext $context): ProfilePageData
    {
        $visit = $context->visit();

        return ProfilePageData::build()->shown($this->content($visit))->finish();
    }

    private function content(Request $visit): DeclaredLayoutData
    {
        $input = $this->requests->forVisit(ProfilePageRequest::class, $visit);

        $key = $input->key();

        return $this->index->of($key->key, [$this->reader->part($key)]);
    }
}
