<?php

declare(strict_types=1);

namespace App\Authorization;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\UserActorType;
use App\Engine\Domains\Contracts\ShippedRecord;
use App\Engine\Domains\RootModel;
use App\Engine\Options\Option;
use App\Engine\Records\RecordOwnerAccess;
use App\Engine\Records\RecordReference;
use Illuminate\Auth\Access\Response;

/**
 * The base of the policy of a record that belongs to one actor: everyone who finds it reads it. Its owner, the agents
 * above that one and every user change and delete it; the agents below its owner only change it.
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
        if ($this->isShipped($record)) {
            return $this->userOnly($actor, $record);
        }

        if ($this->access->allowsChange($actor, $this->ownerIdOf($record))) {
            return Response::allow();
        }

        return $this->refusal($record);
    }

    /**
     * Whether the actor may delete the record; an agent never deletes one of an agent above it.
     */
    public function delete(Actor $actor, RootModel $record): Response
    {
        if ($this->isShipped($record)) {
            return $this->userOnly($actor, $record);
        }

        return $this->decide($actor, $record);
    }

    /**
     * Whether the actor decides about the record: its owner, an agent above that one, or a user.
     */
    final protected function decide(Actor $actor, RootModel $record): Response
    {
        if ($this->access->decidesAbout($actor, $this->ownerIdOf($record))) {
            return Response::allow();
        }

        return $this->refusal($record);
    }

    /**
     * Whether the journal or an extension ships the record.
     */
    final protected function isShipped(RootModel $record): bool
    {
        return $record instanceof ShippedRecord && $record->isShipped();
    }

    /**
     * Whether the actor is a user, who alone changes what is shipped.
     */
    final protected function userOnly(Actor $actor, RootModel $record): Response
    {
        if (new UserActorType()->includes($actor)) {
            return Response::allow();
        }

        return Response::deny(__('core.shipped.user_only', ['name' => RecordReference::of($record)->toText()]));
    }

    /**
     * The refusal, with what an agent does instead.
     */
    private function refusal(RootModel $record): Response
    {
        foreach ($this->ownerIdOf($record) as $ownerId) {
            $reason = $this->prompt->textFor($this->wholeOf($record), $ownerId);

            return Response::deny($reason);
        }

        return Response::deny();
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
