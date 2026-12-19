<?php

declare(strict_types=1);

namespace Domain\Projects;

use App\Engine\Domains\Contracts\DomainRegistry;
use App\Http\Pages\Setups\Data\SetupOptionData;
use Domain\Projects\Contracts\SetupOption;
use Override;

/**
 * Reads the ways to connect a project from every domain that offers one, in the order the domains are enabled.
 */
final readonly class SetupOptionReader implements Contracts\SetupOptionReader
{
    public function __construct(private DomainRegistry $domains) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function options(): array
    {
        return array_map(static fn (SetupOption $option): SetupOptionData => $option->option(), $this->offered());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function dialogOptions(): array
    {
        return array_map(static fn (SetupOption $option): SetupOptionData => $option->dialogOption(), $this->offered());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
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
