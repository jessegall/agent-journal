<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Commands\CreateJournalInvite;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\JournalLinks\Data\CreateJournalInviteData;
use Domain\JournalLinks\Data\MadeInviteData;
use Domain\JournalLinks\Dto\NewInvite;
use Domain\JournalLinks\Models\JournalInvite;
use Domain\JournalLinks\Support\InviteAddress;
use Domain\JournalLinks\Support\InviteLifetime;
use Domain\JournalLinks\Support\LinkSecret;

#[Handles(CreateJournalInviteCommand::class)]
final readonly class CreateJournalInviteHandler extends CommandHandler
{
    public function __construct(private InviteAddress $address, private InviteLifetime $lifetime) {}

    /**
     * Makes a code, keeps its digest and gives the link with it; nothing is made while no other journal can reach this
     * one.
     */
    public function handle(Actor $actor, CreateJournalInviteData $data): MadeInviteData
    {
        $code = LinkSecret::make();
        $link = $this->address->linkTo('journal-invites.show', ['code' => $code]);

        $new = new NewInvite($data->label, LinkSecret::digestOf($code), $this->lifetime->end());
        $invite = JournalInvite::create($actor, $new);

        return MadeInviteData::from([
            'id' => $invite->id,
            'label' => $invite->label,
            'link' => $link,
            'expiresAt' => $invite->expires_at,
            'isTemporary' => $this->address->isTemporary(),
        ]);
    }
}
