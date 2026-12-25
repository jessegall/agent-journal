<?php

declare(strict_types=1);

namespace App\Authorization;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use App\Engine\Options\Option;
use App\Engine\Records\RecordOwnerAccess;
use Illuminate\Auth\Access\Response;

/**
 * The base of the policy of a record that belongs to one actor: everyone who finds it reads it, and its owner, the agents
 * above that one and every user change and delete it.
 */
abstract readonly class OwnedRecordPolicy
{
    public function __construct(private RecordOwnerAccess $access, private ForeignRecordPrompt $prompt) {}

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
    public function update(Actor $actor, RootModel $record): Response
    {
        $owner = $this->ownerIdOf($record);

        if ($this->access->allowsChange($actor, $owner)) {
            return Response::allow();
        }

        foreach ($owner as $ownerId) {
            $reason = $this->prompt->textFor($this->wholeOf($record), $ownerId);

            return Response::deny($reason);
        }

        return Response::deny();
    }

    /**
     * Whether the actor may delete the record.
     */
    public function delete(Actor $actor, RootModel $record): Response
    {
        return $this->update($actor, $record);
    }

    /**
     * The actor the record belongs to; none for one that belongs to nobody.
     *
     * @param  RootModel  $record
     * @return Option<string>
     */
    protected function ownerIdOf(RootModel $record): Option
    {
        return $record->ownerActorId();
    }

    /**
     * The record its owner can give away: the record itself, or the one it stands in.
     */
    protected function wholeOf(RootModel $record): RootModel
    {
        return $record;
    }
}
