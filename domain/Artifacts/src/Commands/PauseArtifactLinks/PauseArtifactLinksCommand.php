<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\PauseArtifactLinks;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Artifacts\Commands\ArtifactCommand;
use App\Engine\Sharing\Enums\LinkDoor;

/**
 * Has no link open until the lease is renewed: all of them, or those through one door.
 *
 * @extends ArtifactCommand<null>
 */
#[InternalCommand]
final readonly class PauseArtifactLinksCommand extends ArtifactCommand
{
    /**
     * @param  Option<LinkDoor>  $door
     */
    public function __construct(public Option $door = new None()) {}
}
