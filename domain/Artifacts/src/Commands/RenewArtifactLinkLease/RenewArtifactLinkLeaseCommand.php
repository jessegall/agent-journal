<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\RenewArtifactLinkLease;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Sharing\Dto\LinkAddress;
use Domain\Artifacts\Commands\ArtifactCommand;

/**
 * Leases the address for links, and ends the links of an address it replaces.
 *
 * @extends ArtifactCommand<null>
 */
#[InternalCommand]
final readonly class RenewArtifactLinkLeaseCommand extends ArtifactCommand
{
    /**
     * @param  LinkAddress  $address
     * @param  string  $rules  the writer as it is now
     * @param  int  $seconds  how long the lease runs from now
     * @param  int  $revision  the lease as it was before the address was read
     * @param  string  $viewerBuild  the number of the viewer that may read under this lease
     * @param  int  $oldestSafe  the oldest copy a link may still show
     */
    public function __construct(
        public LinkAddress $address,
        public string $rules,
        public int $seconds,
        public int $revision,
        public string $viewerBuild,
        public int $oldestSafe,
    ) {}
}
