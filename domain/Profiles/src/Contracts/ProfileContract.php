<?php

declare(strict_types=1);

namespace Domain\Profiles\Contracts;

use App\Engine\Domains\Contracts\ApiRecord;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;

/**
 * A profile as other domains get it: its name and what an agent on it runs.
 */
interface ProfileContract extends ApiRecord
{
    /**
     * The name it goes by.
     */
    public string $name { get; }

    /**
     * The driver its agents run.
     */
    public AccountProvider $driver { get; }

    /**
     * The model its agents run.
     */
    public string $model { get; }

    /**
     * How hard the model thinks.
     */
    public string $effort { get; }

    /**
     * What a user chose of the grant with the key; empty when nothing was chosen.
     *
     * @param  string  $key
     * @return list<string>
     */
    public function grantsOf(string $key): array;

    /**
     * Whether its agents may change files.
     */
    public function writesFiles(): bool;

    /**
     * Whether it is the profile the journal ships for a new chat.
     */
    public function isShippedDefault(): bool;
}
