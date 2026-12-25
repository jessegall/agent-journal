<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Data\Contract;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Engine\Records\Attributes\ExternalId;
use Domain\JournalLinks\Dto\NewRemoteMember;
use Domain\JournalLinks\Enums\RemoteMemberType;
use Domain\JournalLinks\Support\OutsideName;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Attributes\Validation\Regex;

/**
 * Someone who takes part in a shared chat, as the journal they are from names them.
 */
final class MemberData extends JournalData
{
    /**
     * @param  string  $id  their id in their own journal
     * @param  string  $name
     * @param  string  $type  user or agent; any other counts as a user
     */
    public function __construct(
        #[ExternalId('another journal')]
        #[Regex('/^[0-9A-Za-z]{1,26}$/D')]
        public readonly string $id,
        public readonly string $name = '',
        #[MapName('kind')]
        public readonly string $type = RemoteMemberType::User->value,
    ) {}

    /**
     * An actor of this journal as the other one gets them.
     */
    public static function ofActor(Actor $actor, RemoteMemberType $type): self
    {
        return new self($actor->actorId(), OutsideName::of($actor->name()), $type->value);
    }

    /**
     * The member as this journal keeps them.
     */
    public function remoteMember(): NewRemoteMember
    {
        $type = Option::fromValue(RemoteMemberType::tryFrom($this->type))->getOrElse(RemoteMemberType::User);

        return new NewRemoteMember($this->id, OutsideName::of($this->name), $type);
    }
}
