<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use Carbon\CarbonInterface;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\JournalLinks\Dto\NewHostLink;
use Domain\JournalLinks\Dto\NewInvite;
use Domain\JournalLinks\Dto\NewRemoteMember;
use Domain\JournalLinks\Enums\RemoteMemberType;
use Domain\JournalLinks\Models\JournalInvite;
use Domain\JournalLinks\Models\JournalLink;
use Domain\JournalLinks\Models\RemoteMember;
use Domain\JournalLinks\Support\LinkSecret;
use Illuminate\Support\Str;
use Tests\Support\EngineTestCase;

/**
 * Makes invites, links and members of other journals.
 *
 * @phpstan-require-extends EngineTestCase
 */
trait SeedsJournalLinks
{
    /**
     * An invite of the actor that works for a day unless given otherwise.
     */
    private function invite(
        Actor $actor,
        string|null $code = null,
        CarbonInterface|null $expiresAt = null,
    ): JournalInvite {
        $digest = LinkSecret::digestOf($code ?? LinkSecret::make());

        $new = new NewInvite('Website', $digest, $expiresAt ?? now()->addDay());

        return $this->seedAsCommand(static fn (): JournalInvite => JournalInvite::create($actor, $new));
    }

    /**
     * A chat of the actor that another journal joined with the key.
     */
    private function hostLink(
        Actor $actor,
        string|null $key = null,
        string $journalName = 'Journal of Ada',
    ): JournalLink {
        $inbox = $this->domain(InboxesApi::class)->createFor($actor, 'Website', $actor);

        return $this->shareChat($actor, $inbox, $key, $journalName);
    }

    /**
     * Lets another journal join the chat the actor has.
     */
    private function shareChat(
        Actor $actor,
        InboxContract $inbox,
        string|null $key = null,
        string $journalName = 'Journal of Ada',
    ): JournalLink {
        $digest = LinkSecret::digestOf($key ?? LinkSecret::make());

        $joined = new NewHostLink($journalName, $digest, []);

        return $this->seedAsCommand(static fn (): JournalLink => JournalLink::createForHost($actor, $inbox, $joined));
    }

    /**
     * Someone of the other journal who takes part in the chat.
     */
    private function remoteMember(
        JournalLink $link,
        string $name = 'Ada',
        RemoteMemberType $type = RemoteMemberType::User,
        string|null $remoteId = null,
    ): RemoteMember {
        return RemoteMember::create($link, new NewRemoteMember($remoteId ?? (string) Str::ulid(), $name, $type));
    }
}
