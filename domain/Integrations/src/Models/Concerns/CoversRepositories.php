<?php

declare(strict_types=1);

namespace Domain\Integrations\Models\Concerns;

use App\Engine\Git\RepositoryAddress;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/**
 * Stands for one repository, or for every repository of its owner when it names none.
 */
trait CoversRepositories
{
    /**
     * Whether the repository falls under it.
     */
    public function covers(RepositoryAddress $address): bool
    {
        return $this->host === $address->host
            && $this->owner === $address->owner
            && $this->name->filterNot(static fn (string $name): bool => $name === $address->name)->isEmpty();
    }

    /**
     * Keeps what the repository falls under: its own, and that of its whole owner.
     *
     * @param  Builder<self>  $query
     * @param  RepositoryAddress  $address
     */
    #[Scope]
    protected function covering(Builder $query, RepositoryAddress $address): void
    {
        $query->where('host', $address->host)
            ->where('owner', $address->owner)
            ->where(static fn (Builder $names) => $names->whereNull('name')->orWhere('name', $address->name));
    }
}
