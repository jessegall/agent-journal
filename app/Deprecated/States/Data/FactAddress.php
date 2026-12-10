<?php

declare(strict_types=1);

namespace App\Deprecated\States\Data;

use App\Deprecated\Actors\ActorReference;
use App\Inboxes\Models\Inbox;
use App\Deprecated\Support\Data\RecordIdentity;
use Spatie\LaravelData\Data;

/**
 * Who a change is for and its inbox, captured when it happened.
 *
 * @deprecated
 */
final class FactAddress extends Data
{
    public function __construct(
        public readonly ActorReference $recipient,
        public readonly RecordIdentity $inbox,
    ) {}

    /**
     * The address as plain fields a row or a delivery keeps, read back by fromFields.
     *
     * @return array{recipient: array{type: string, id: string}, inbox: array{type: string, id: string}}
     */
    public function toFields(): array
    {
        $recipient = [
            'type' => $this->recipient->actorType(),
            'id' => $this->recipient->actorId(),
        ];

        $inbox = [
            'type' => $this->inbox->type,
            'id' => $this->inbox->id,
        ];

        return [
            'recipient' => $recipient,
            'inbox' => $inbox,
        ];
    }

    /**
     * @param  array{recipient: array{type: string, id: string}, inbox: array{type: string, id: string}}  $fields
     */
    public static function fromFields(array $fields): self
    {
        $recipient = ActorReference::fromStored($fields['recipient']['type'], $fields['recipient']['id']);
        $inbox = new RecordIdentity($fields['inbox']['type'], $fields['inbox']['id']);

        return new self($recipient, $inbox);
    }

    /**
     * The agent itself, in the inbox it is working in.
     */
    public static function agentIn(string $agentId, string $inboxId): self
    {
        $agent = ActorReference::forAgent($agentId);
        $inbox = new RecordIdentity(Inbox::linkType(), $inboxId);

        return new self($agent, $inbox);
    }
}
