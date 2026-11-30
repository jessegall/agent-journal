<?php

declare(strict_types=1);

namespace App\Connections\Data;

use App\Models\Connections\IntegrationAccount;
use App\Models\Connections\IntegrationApplication;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One page of the owner's accounts, oldest first, and where the next page starts.
 */
#[TypeScript]
final class IntegrationAccountListData extends Data
{
    /**
     * @param  list<IntegrationAccountData>  $rows
     */
    public function __construct(
        #[DataCollectionOf(IntegrationAccountData::class)]
        public readonly array $rows,
        public readonly string|null $nextCursor,
    ) {}

    /**
     * @param  CursorPaginator<int, IntegrationAccount>  $page
     */
    public static function fromPage(CursorPaginator $page): self
    {
        $accounts = $page->items();

        $applications = IntegrationApplication::query()
            ->whereKey(array_map(fn (IntegrationAccount $account) => $account->application_id, $accounts))
            ->get()
            ->keyBy('id');

        $rows = array_map(
            fn (IntegrationAccount $account) => IntegrationAccountData::fromAccount(
                $account,
                $applications[$account->application_id],
            ),
            $accounts,
        );

        $next = $page->nextCursor();

        if ($next === null) {
            return new self(array_values($rows), null);
        }

        return new self(array_values($rows), $next->encode());
    }
}
