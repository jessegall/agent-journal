<?php

declare(strict_types=1);

namespace App\Authorization;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Domains\RootModel;
use App\Engine\Records\Contracts\OwnedRecord;
use App\Engine\Records\RecordOwnerAccess;
use App\Engine\Records\RecordReference;
use Illuminate\Auth\Access\Response;

/**
 * The base of the policy of a record that belongs to one actor: everyone who finds it reads it, and its owner, the agents
 * above that one and every user change and delete it.
 */
abstract readonly class OwnedRecordPolicy
{
    public function __construct(private RecordOwnerAccess $access, private ActorNameReader $names) {}

    /**
     * Whether the actor may read the record.
     */
    public function view(): bool
    {
        return true;
    }

    /**
     * Whether the actor may change the record, with what an agent does instead when it may not.
     */
    public function update(Actor $actor, OwnedRecord&RootModel $record): Response
    {
        if ($this->access->allowsChange($actor, $record)) {
            return Response::allow();
        }

        foreach ($record->ownerActorId() as $ownerId) {
            return Response::deny(__('core.policy.owned_by_another', [
                'record' => RecordReference::of($record)->toText(),
                'owner' => $this->names->nameOf($ownerId),
            ]));
        }

        return Response::deny();
    }

    /**
     * Whether the actor may delete the record.
     */
    public function delete(Actor $actor, OwnedRecord&RootModel $record): Response
    {
        return $this->update($actor, $record);
    }
}
