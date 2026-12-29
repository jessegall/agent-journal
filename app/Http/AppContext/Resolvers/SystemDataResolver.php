<?php

declare(strict_types=1);

namespace App\Http\AppContext\Resolvers;

use App\Engine\Updates\CommitFormatter;
use App\Engine\Updates\Contracts\UpdateFolder;
use App\Http\AppContext\SystemData;
use App\Http\Pages\Contracts\PageResolver;
use Carbon\CarbonImmutable;
use Override;

/**
 * The journal's own state, from the status the host updater last wrote.
 *
 * @implements PageResolver<SystemData>
 */
final readonly class SystemDataResolver implements PageResolver
{
    public function __construct(private UpdateFolder $folder) {}

    /**
     * The version that runs and whether an update works now.
     */
    #[Override]
    public function resolve(): SystemData
    {
        $status = $this->folder->status();

        return SystemData::from([
            'version' => CommitFormatter::shownOf($status->installed),
            'isUpdating' => $status->isHoldingWork(CarbonImmutable::now()),
        ]);
    }
}
