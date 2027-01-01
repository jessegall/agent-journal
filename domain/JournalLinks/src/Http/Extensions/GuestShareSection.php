<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Http\Extensions;

use App\Engine\Actors\CurrentActor;
use App\Engine\Data\PageComponentData;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use App\Http\Data\ShareSectionData;
use App\Http\Support\OwnerCheck;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\ChatShareSource;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\JournalLinks\Data\GuestShareData;
use Domain\JournalLinks\Dto\StandingAddress;
use Domain\JournalLinks\Http\Settings\TunnelsSection;
use Domain\JournalLinks\Support\GuestHosts;
use Domain\JournalLinks\Support\GuestPlaces;
use Domain\JournalLinks\Support\GuestRowReader;
use Domain\JournalLinks\Support\StandingAddressReader;
use Override;

/**
 * The part of the dialog that shares a chat about letting a guest in by a link.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class GuestShareSection implements ChatShareSource
{
    public function __construct(
        private CurrentActor $viewer,
        private GuestHosts $hosts,
        private GuestRowReader $rows,
        private StandingAddressReader $addresses,
        private InboxesApi $inboxes,
        private AgentsApi $agents,
        private OwnerCheck $owner,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function sectionFor(string $chatId): Option
    {
        if (! $this->hosts->mayInvite($this->viewer->actor()->actorId(), $chatId)) {
            return new None();
        }

        return new Some(new ShareSectionData(
            PageComponentData::ofPage(self::class, 'components/share/GuestShareSection'),
            $this->contentOf($chatId),
            __('journal-links.guest.way.label'),
            __('journal-links.guest.way.line'),
            Icon::Link,
        ));
    }

    /**
     * The links of the chat, and the address a new one would stand at.
     */
    private function contentOf(string $chatId): GuestShareData
    {
        $address = $this->addresses->read();

        return GuestShareData::from([
            'createHref' => route('guest-links.store', $chatId),
            'guests' => $this->rows->read($chatId),
            'places' => GuestPlaces::IN_CHAT_LIMIT,
            'isTunnel' => $address->filter(static fn (StandingAddress $found): bool => $found->isTunnel)->isDefined(),
            'address' => $address->map(static fn (StandingAddress $found): string => "https://{$found->host}"),
            'agentName' => $this->agentNameOf($chatId),
            'setUpHref' => $this->setUpHref(),
            'restriction' => $this->restriction(),
        ]);
    }

    /**
     * The name of the agent of the chat; none for a chat without one.
     *
     * @param  string  $chatId
     * @return Option<string>
     */
    private function agentNameOf(string $chatId): Option
    {
        $chats = $this->inboxes->findMany(InboxFilters::all()->only($chatId)->withMembers());
        $memberIds = $chats->flatMap->memberActorIds()->values()->all();
        $agents = $this->agents->findMany(AgentFilters::forActors($memberIds)->limit(1));

        return Option::fromValue($agents->first())->map(static fn (AgentContract $agent): string => $agent->name);
    }

    /**
     * Where a tunnel is set up, for who may do so.
     *
     * @return Option<string>
     */
    private function setUpHref(): Option
    {
        if ($this->owner->passes()) {
            return new Some(route(TunnelsSection::ROUTE));
        }

        return new None();
    }

    /**
     * Who to ask for a tunnel, for who may not set one up.
     *
     * @return Option<string>
     */
    private function restriction(): Option
    {
        if ($this->owner->passes()) {
            return new None();
        }

        return new Some(__('journal-links.tunnels.ask_owner'));
    }
}
