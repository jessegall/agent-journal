<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\Attributes\Buildable;
use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Http\Data\Builders\UserItemDataBuilder;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A user on the Users page: who they are, what they are, and what an owner can do with them.
 */
#[Buildable]
#[TypeScript]
final class UserItemData extends JournalData
{
    use UserItemDataBuilder;

    /**
     * @param  string  $id
     * @param  string  $name
     * @param  string  $email
     * @param  string  $firstName
     * @param  string  $role
     * @param  bool  $isYou
     * @param  Option<string>  $joinedOn  the day they joined, in words; none for someone who has not
     * @param  Option<string>  $belongings  what only they have, such as "1 account, 2 chats"; none for nothing
     * @param  Option<string>  $joinHref  the link an added user joins with; none once they joined
     * @param  Option<PageActionData>  $changeRole  none for the owner who looks
     * @param  Option<PageActionData>  $delete  none for the owner who looks
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $name,
        public readonly string $email,
        public readonly string $firstName,
        public readonly string $role,
        public readonly bool $isYou,
        public readonly Option $joinedOn,
        public readonly Option $belongings,
        public readonly Option $joinHref,
        public readonly Option $changeRole,
        public readonly Option $delete,
    ) {}
}
