<?php

declare(strict_types=1);

namespace App\Accounts\Data;

use App\Web\Creation\Buildable;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class AccountListPageData extends Data
{
    /** @use Buildable<AccountListPageDataFields> */
    use Buildable;

    protected const string FIELDS = AccountListPageDataFields::class;

    /** @param list<AccountRowData> $rows */
    public function __construct(
        #[DataCollectionOf(AccountRowData::class)]
        public readonly array $rows,
        public readonly int $total,
        public readonly int $page,
        public readonly int $lastPage,
        public readonly AccountListData|null $addForm,
    ) {}
}
