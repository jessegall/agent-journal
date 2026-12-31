<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Overview;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Overview\Contracts\OverviewSection;
use Override;

/**
 * The first lines of every overview: an agent writes plainly, in the language of its user.
 */
final readonly class PlainLanguageSection implements OverviewSection
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function heading(): string
    {
        return __('agents.overview.plain_language');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function priority(): int
    {
        return 1200;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function linesFor(Actor $actor): array
    {
        return [__('agents.overview.plain_language_lines')];
    }
}
