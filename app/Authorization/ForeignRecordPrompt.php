<?php

declare(strict_types=1);

namespace App\Authorization;

use App\Engine\Actors\ActorPresenceReader;
use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Domains\RootModel;
use App\Engine\Records\Contracts\TransferableRecord;
use App\Engine\Records\RecordReference;

/**
 * The words an agent gets about a record it may not change: whose it is, and who can change it or give it away.
 */
final readonly class ForeignRecordPrompt
{
    public function __construct(private ActorNameReader $names, private ActorPresenceReader $presence) {}

    /**
     * The words for a record of the owner. Only one that can be handed over names that way, and once the owner is gone a
     * user does it.
     */
    public function textFor(RootModel $record, string $ownerId): string
    {
        $isTransferable = $record instanceof TransferableRecord;

        $key = match ($this->presence->isGone($ownerId)) {
            true => $isTransferable ? 'owner_gone' : 'owner_gone_fixed',
            false => $isTransferable ? 'owned_by_another' : 'owned_by_another_fixed',
        };

        return __("core.policy.{$key}", [
            'record' => RecordReference::of($record)->toText(),
            'owner' => $this->names->nameOf($ownerId),
        ]);
    }
}
