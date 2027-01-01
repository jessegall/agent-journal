<?php

declare(strict_types=1);

namespace App\Engine\Sharing\Commands\PauseSharedLinkLease;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Command;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sharing\Enums\LinkDoor;

/**
 * Has no shared page open until the lease is renewed.
 *
 * @extends Command<null>
 */
#[InternalCommand]
final readonly class PauseSharedLinkLeaseCommand extends Command
{
    /**
     * @param  Option<LinkDoor>  $door  only a lease through this door is closed
     */
    public function __construct(public Option $door = new None()) {}
}
