<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Users page: every user, and the dialog that adds one.
 */
#[TypeScript]
final class UsersData extends JournalData
{
    /**
     * @param  list<UserItemData>  $users
     * @param  DialogReferenceData  $addDialog
     */
    public function __construct(
        #[DataCollectionOf(UserItemData::class)]
        public readonly array $users,
        public readonly DialogReferenceData $addDialog,
    ) {}
}
