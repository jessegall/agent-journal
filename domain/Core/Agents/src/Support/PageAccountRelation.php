<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Domains\PageMemory;
use App\Engine\Drivers\Accounts\Models\Account;
use Domain\Core\Agents\Models\Agent;
use Illuminate\Container\Container;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Override;

/**
 * The account of an agent, which a page reads once for all agents on it, whichever part of the page reads them.
 *
 * @template TAgent of Agent
 *
 * @extends BelongsTo<Account, TAgent>
 */
final class PageAccountRelation extends BelongsTo
{
    /**
     * The accounts of the agents it is loaded for.
     *
     * @var list<string>
     */
    private array $accountIds = [];

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addEagerConstraints(array $models): void
    {
        $this->accountIds = array_values(array_filter($this->getEagerModelKeys($models), is_string(...)));

        parent::addEagerConstraints($models);
    }

    /**
     * {@inheritDoc}
     *
     * @return Collection<int, Account>
     */
    #[Override]
    public function getEager(): Collection
    {
        $accounts = Container::getInstance()->make(PageMemory::class)->rememberEach(
            self::class,
            $this->accountIds,
            static fn (array $ids): array => Account::query()->whereKey($ids)->get()->keyBy('id')->all(),
        );

        return new Collection(array_values($accounts));
    }
}
