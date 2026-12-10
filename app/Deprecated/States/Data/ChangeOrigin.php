<?php

declare(strict_types=1);

namespace App\Deprecated\States\Data;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Support\Data\RecordIdentity;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Data;
use App\Deprecated\States\Data\FactAddress;

/**
 * Where one committed change came from: its own id, which a retry reuses, the record that decides who may see it,
 * when it happened (ISO 8601 to the microsecond), who acted, and the address and message it answers when it has them.
 *
 * @deprecated
 */
final class ChangeOrigin extends Data
{
    private const string TIME_FORMAT = 'Y-m-d\TH:i:s.uP';

    public function __construct(
        public readonly string $occurrenceId,
        public readonly RecordIdentity $permissionSubject,
        public readonly string $at,
        public readonly ActorReference $actor,
        public readonly FactAddress|null $address = null,
        public readonly RecordIdentity|null $message = null,
    ) {}

    /**
     * The origin of a change that happened at this moment.
     */
    public static function of(
        string $occurrenceId,
        RecordIdentity $permissionSubject,
        CarbonImmutable $moment,
        ActorReference $actor,
        FactAddress|null $address = null,
    ): self {
        $at = $moment->format(self::TIME_FORMAT);

        return new self($occurrenceId, $permissionSubject, $at, $actor, $address);
    }

    /**
     * The origin as plain fields a delivery keeps, read back by fromFields.
     *
     * @return array<string, mixed>
     */
    public function toFields(): array
    {
        return [
            'occurrence_id' => $this->occurrenceId,
            'permission_subject' => self::identityFields($this->permissionSubject),
            'at' => $this->at,
            'actor' => self::actorFields($this->actor),
            'address' => $this->addressFields(),
            'message' => $this->messageFields(),
        ];
    }

    /**
     * @param  array<string, mixed>  $fields
     */
    public static function fromFields(array $fields): self
    {
        $address = self::addressOf($fields['address']);
        $message = self::messageOf($fields['message']);
        $subject = self::identityOf($fields['permission_subject']);
        $actor = self::actorOf($fields['actor']);

        return new self((string) $fields['occurrence_id'], $subject, (string) $fields['at'], $actor, $address, $message);
    }

    public function occurredAt(): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat(self::TIME_FORMAT, $this->at) ?: CarbonImmutable::parse($this->at);
    }

    /**
     * @return array{recipient: array{type: string, id: string}, inbox: array{type: string, id: string}}|null
     */
    private function addressFields(): array|null
    {
        return $this->address?->toFields();
    }

    /**
     * @return array{type: string, id: string}|null
     */
    private function messageFields(): array|null
    {
        if ($this->message === null) {
            return null;
        }

        return self::identityFields($this->message);
    }

    /**
     * @param  array{recipient: array{type: string, id: string}, inbox: array{type: string, id: string}}|null  $fields
     */
    private static function addressOf(array|null $fields = null): FactAddress|null
    {
        if ($fields === null) {
            return null;
        }

        return FactAddress::fromFields($fields);
    }

    /**
     * @param  array{type: string, id: string}|null  $fields
     */
    private static function messageOf(array|null $fields = null): RecordIdentity|null
    {
        if ($fields === null) {
            return null;
        }

        return self::identityOf($fields);
    }

    /**
     * @return array{type: string, id: string}
     */
    private static function identityFields(RecordIdentity $identity): array
    {
        return [
            'type' => $identity->type,
            'id' => $identity->id,
        ];
    }

    /**
     * @return array{type: string, id: string}
     */
    private static function actorFields(ActorReference $actor): array
    {
        return [
            'type' => $actor->actorType(),
            'id' => $actor->actorId(),
        ];
    }

    /**
     * @param  array{type: string, id: string}  $fields
     */
    private static function identityOf(array $fields): RecordIdentity
    {
        return new RecordIdentity($fields['type'], $fields['id']);
    }

    /**
     * @param  array{type: string, id: string}  $fields
     */
    private static function actorOf(array $fields): ActorReference
    {
        return ActorReference::fromStored($fields['type'], $fields['id']);
    }
}
