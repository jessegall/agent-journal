<?php

declare(strict_types=1);

namespace Domain\Profiles\Contracts;

use App\Engine\Domains\Contracts\ApiRecord;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Options\Option;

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
     * The image its agents start on; none for the bare agent image.
     *
     * @var Option<string>
     */
    public Option $toolkitImageId { get; }

    /**
     * Each address its agents may reach besides the web, with its port.
     *
     * @return list<string>
     */
    public function addressLabels(): array;

    /**
     * What a user chose of the grant with the key; empty when nothing was chosen.
     *
     * @param  string  $key
     * @return list<string>
     */
    public function grantsOf(string $key): array;

    /**
     * What a user chose of the grant with the key, for the journal tool that uses it; empty when the profile refuses that
     * tool.
     *
     * @param  string  $key
     * @param  string  $journalTool
     * @return list<string>
     */
    public function grantedValues(string $key, string $journalTool): array;

    /**
     * Why it refuses its agents a journal subagent; none when it allows one.
     *
     * @return Option<string>
     */
    public function journalDispatchRefusal(): Option;

    /**
     * Whether its agents may change files.
     */
    public function writesFiles(): bool;

    /**
     * Whether it is the profile the journal ships for a new chat.
     */
    public function isShippedDefault(): bool;
}
