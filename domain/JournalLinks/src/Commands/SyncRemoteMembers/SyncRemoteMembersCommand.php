<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Commands\SyncRemoteMembers;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\JournalLinks\Commands\JournalLinkCommand;
use Domain\JournalLinks\Dto\NewRemoteMember;
use Domain\JournalLinks\Models\JournalLink;
use Domain\JournalLinks\Resources\JournalLinkResource;

/**
 * Brings the members from the other journal in line with who takes part there now.
 *
 * @extends JournalLinkCommand<JournalLinkResource>
 */
#[Atomic]
#[InternalCommand]
final readonly class SyncRemoteMembersCommand extends JournalLinkCommand
{
    /**
     * @param  string  $linkId
     * @param  list<NewRemoteMember>  $members
     */
    public function __construct(
        #[Target(JournalLink::class)]
        public string $linkId,
        public array $members,
    ) {}
}
