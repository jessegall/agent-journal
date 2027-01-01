<?php

declare(strict_types=1);

namespace App\Engine\Sharing\Commands\RenewSharedLinkLease;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Command;
use App\Engine\Sharing\Dto\LinkAddress;

/**
 * Leases the address for the shared pages of the types that are on.
 *
 * @extends Command<null>
 */
#[InternalCommand]
final readonly class RenewSharedLinkLeaseCommand extends Command
{
    /**
     * @param  LinkAddress  $address
     * @param  int  $seconds  how long the lease runs from now
     * @param  int  $revision  the lease as it was before the address was read
     * @param  string  $viewerBuild  the number of the viewer that may read under this lease
     */
    public function __construct(
        public LinkAddress $address,
        public int $seconds,
        public int $revision,
        public string $viewerBuild,
    ) {}
}
