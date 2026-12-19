<?php

declare(strict_types=1);

namespace Domain\Projects;

use App\Engine\Domains\Contracts\DomainRegistry;
use App\Http\Data\CreationOptionData;
use App\Http\Pages\Setups\Data\SetupOptionData;
use Domain\Projects\Contracts\SetupOption;

/**
 * Reads the ways to connect a project from every domain that offers one, in the order the domains are enabled.
 */
final readonly class SetupOptionReader
{
    public function __construct(private DomainRegistry $domains) {}

    /**
     * The card of every way in the setup.
     *
     * @return list<SetupOptionData>
     */
    public function options(): array
    {
        return array_map(static fn (SetupOption $option): SetupOptionData => $option->option(), $this->offered());
    }

    /**
     * The card of every way in the add project dialog.
     *
     * @return list<SetupOptionData>
     */
    public function dialogOptions(): array
    {
        return array_map(static fn (SetupOption $option): SetupOptionData => $option->dialogOption(), $this->offered());
    }

    /**
     * The items a list of projects to start in ends with, from each way it does not offer already.
     *
     * @return list<CreationOptionData>
     */
    public function projectListOptions(): array
    {
        $options = [];

        foreach ($this->offered() as $way) {
            array_push($options, ...$way->projectListOption());
        }

        return $options;
    }

    /**
     * Every way that can be offered now.
     *
     * @return list<SetupOption>
     */
    private function offered(): array
    {
        $options = $this->domains->extensionsOf(SetupOption::class);

        return array_values(array_filter($options, static fn (SetupOption $option): bool => $option->isOffered()));
    }
}
