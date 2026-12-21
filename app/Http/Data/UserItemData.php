<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A user in the Users section: who they are, what they are, and what an owner can do with them.
 */
#[TypeScript]
final class UserItemData extends JournalData
{
    /**
     * @param  string  $id
     * @param  string  $name
     * @param  string  $email
     * @param  string  $role
     * @param  Option<string>  $joinHref  the link an added user joins with; none once they joined
     * @param  list<PageActionData>  $actions
     */
    public function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly string $email,
        public readonly string $role,
        public readonly Option $joinHref,
        #[DataCollectionOf(PageActionData::class)]
        public readonly array $actions,
    ) {}
}
