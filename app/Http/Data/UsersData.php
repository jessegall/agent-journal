<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Users section of the settings: every user, and where a new one is sent.
 */
#[TypeScript]
final class UsersData extends JournalData
{
    /**
     * @param  list<UserItemData>  $users
     * @param  string  $addHref
     */
    public function __construct(
        #[DataCollectionOf(UserItemData::class)]
        public readonly array $users,
        public readonly string $addHref,
    ) {}
}
