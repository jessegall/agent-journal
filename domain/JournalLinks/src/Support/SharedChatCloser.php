<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Support;

use Domain\JournalLinks\Enums\JournalLinkRole;
use Domain\JournalLinks\Enums\LinkEnding;
use Domain\JournalLinks\Jobs\EraseLinkKey;
use Domain\JournalLinks\Models\JournalInvite;
use Domain\JournalLinks\Models\JournalLink;
use Generator;
use Illuminate\Container\Attributes\Scoped;

/**
 * Ends what only works at an address the journal left: the chats another journal joined here, and the open invites.
 */
#[Scoped]
final readonly class SharedChatCloser
{
    public function __construct(private PublicAddress $address, private TunnelAddressDependents $dependents) {}

    /**
     * Ends them all, and what else is kept at the tunnel's address, with the jobs that erase their keys. A chat somebody here joined goes on. A journal with a public
     * domain of its own keeps them all, as their links use that.
     *
     * @return Generator<int, EraseLinkKey>
     */
    public function closeAll(): Generator
    {
        $this->dependents->end();

        if ($this->address->isPublic()) {
            return;
        }

        foreach (JournalInvite::query()->open()->get() as $invite) {
            $invite->cancel();
        }

        foreach (JournalLink::query()->openAs(JournalLinkRole::Host)->get() as $link) {
            $references = $link->key_reference;

            $link->end(LinkEnding::Moved);

            foreach ($references as $reference) {
                yield new EraseLinkKey($reference);
            }
        }
    }
}
