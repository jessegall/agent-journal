<?php

declare(strict_types=1);

namespace Domain\Instructions\Tests\Overview;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Publishing\Contracts\PublishedTextReader;
use Override;

/**
 * The same published text for every agent.
 */
final readonly class PublishedText implements PublishedTextReader
{
    public function __construct(private string $text) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function textOf(string $actorId): Option
    {
        return new Some($this->text);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function pinnedTextOf(string $actorId): Option
    {
        return new Some($this->text);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function versionOf(string $actorId): Option
    {
        return new None();
    }
}
