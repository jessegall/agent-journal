<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Commands\StartJoining;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\JournalLinks\Commands\JournalLinkCommand;
use Domain\JournalLinks\Dto\InviteLink;
use Domain\JournalLinks\Resources\JournalLinkResource;

/**
 * Keeps that the actor joins another journal with an invite, with a sealed key for the link, before that journal is
 * contacted. The same invite gives the same link again, with the same key.
 *
 * @extends JournalLinkCommand<JournalLinkResource>
 */
#[InternalCommand]
final readonly class StartJoiningCommand extends JournalLinkCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(public InviteLink $invite) {}
}
