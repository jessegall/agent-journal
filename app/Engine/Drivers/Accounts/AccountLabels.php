<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts;

use App\Engine\Domains\Contracts\ResultFormat;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\ResourceFilters;
use Closure;
use Illuminate\Support\Collection;
use Override;

/**
 * Gives the saved labels of the selected accounts, by account id.
 *
 * @implements ResultFormat<Collection<string, string>>
 */
final readonly class AccountLabels implements ResultFormat
{
    #[Override]
    public function read(ResourceFilters $filters, ModelQuery $query, Closure $recordOf): Collection
    {
        $filters->assertBounded();
        $filters->assertLoadsNothing();

        $accounts = $filters->applyTo($query);

        /**
         * @var Collection<string, string>
         */
        return $accounts->valuesByKey('label');
    }
}
