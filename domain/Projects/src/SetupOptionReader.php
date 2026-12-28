<?php

declare(strict_types=1);

namespace Domain\Projects;

use App\Engine\Domains\Contracts\Journal;
use App\Http\Pages\Setups\Data\SetupOptionData;
use Domain\Projects\Contracts\SetupOption;
use Override;

/**
 * Reads the ways to connect a project from every domain that offers one, in the order the domains are enabled.
 */
final readonly class SetupOptionReader implements Contracts\SetupOptionReader
{
    public function __construct(private Journal $journal) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function options(): array
    {
        return array_map(static fn (SetupOption $option): SetupOptionData => $option->option(), $this->ways());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function dialogOptions(): array
    {
        return array_map(static fn (SetupOption $option): SetupOptionData => $option->dialogOption(), $this->ways());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function projectListWays(): array
    {
        $offered = array_filter(
            $this->ways(),
            static fn (SetupOption $way): bool => $way->projectListOption()->isDefined(),
        );

        return array_values($offered);
    }

    /**
     * Every way to connect a project that works where the user is.
     *
     * @return list<SetupOption>
     */
    private function ways(): array
    {
        $ways = $this->journal->extensions()->implementing(SetupOption::class)->make();

        return array_values(array_filter($ways, static fn (SetupOption $way): bool => $way->isOffered()));
    }
}
