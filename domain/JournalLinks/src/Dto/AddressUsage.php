<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\JournalLinks\Data\AddressedChatData;

/**
 * What uses the address of the journal: the chats and invites that need the address of the journal, and the chats that go on without it.
 */
final class AddressUsage extends JournalDto
{
    /**
     * @param  list<AddressedChatData>  $hosted
     * @param  list<AddressedChatData>  $invites
     * @param  list<AddressedChatData>  $joined
     * @param  int  $hostedCount  how many chats need it, also of other users
     * @param  Option<string>  $endsAt  when the first of them ends for want of the address; none while all work
     * @param  int  $inviteCount  how many invites are open, also of other users
     * @param  Option<AddressedChatData>  $machines  none while machines do not come in through the tunnel
     * @param  string  $mark  tells whether all this and the choice of service still hold
     * @param  bool  $isOwnAddress  whether the journal has a public domain of its own, which no tunnel changes
     * @param  Option<AddressedChatData>  $links  none while nothing else needs the address of the tunnel
     */
    public function __construct(
        public readonly array $hosted,
        public readonly array $invites,
        public readonly array $joined,
        public readonly int $hostedCount,
        public readonly Option $endsAt,
        public readonly int $inviteCount,
        public readonly Option $machines,
        public readonly string $mark,
        public readonly bool $isOwnAddress,
        public readonly Option $links = new None(),
    ) {}

    /**
     * Whether nothing needs the address.
     */
    public function isEmpty(): bool
    {
        return $this->isOwnAddress || $this->dependents() === [];
    }

    /**
     * What stops without the address.
     *
     * @return list<AddressedChatData>
     */
    public function dependents(): array
    {
        return [...$this->hosted, ...$this->invites, ...$this->links, ...$this->machines];
    }
}
