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
     * The program its agents run.
     */
    public AccountProvider $program { get; }

    /**
     * The model its agents run.
     */
    public string $model { get; }

    /**
     * How hard the model thinks.
     */
    public string $effort { get; }

    /**
     * Whether its agents may change files.
     */
    public function writesFiles(): bool;

    /**
     * Whether it is the profile the journal ships for a new chat.
     */
    public function isShippedDefault(): bool;
}
