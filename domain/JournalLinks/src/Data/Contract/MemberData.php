<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Data\Contract;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Domain\JournalLinks\Dto\NewRemoteMember;
use Domain\JournalLinks\Enums\RemoteMemberKind;
use Domain\JournalLinks\Support\OutsideName;
use Spatie\LaravelData\Attributes\Validation\Regex;

/**
 * Someone who takes part in a shared chat, as the journal they are from names them.
 */
final class MemberData extends JournalData
{
    /**
     * @param  string  $id  what their own journal knows them by
     * @param  string  $name
     * @param  string  $kind  user or agent; any other counts as a user
     */
    public function __construct(
        #[Regex('/^[0-9A-Za-z]{1,26}$/D')]
        public readonly string $id,
        public readonly string $name = '',
        public readonly string $kind = RemoteMemberKind::User->value,
    ) {}

    /**
     * The member as this journal keeps them.
     */
    public function remoteMember(): NewRemoteMember
    {
        $kind = Option::fromValue(RemoteMemberKind::tryFrom($this->kind))->getOrElse(RemoteMemberKind::User);

        return new NewRemoteMember($this->id, OutsideName::of($this->name), $kind);
    }
}
