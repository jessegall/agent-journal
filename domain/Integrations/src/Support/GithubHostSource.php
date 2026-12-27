<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Options\Option;
use App\Enums\Icon;
use Domain\Integrations\Dto\RepositoryAddress;
use Domain\Projects\Contracts\RepositoryHostSource;
use Domain\Projects\Dto\RepositoryHost;
use Override;

/**
 * Names the repositories at GitHub by their owner and name.
 */
final readonly class GithubHostSource implements RepositoryHostSource
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function hostOf(string $remote): Option
    {
        return RepositoryAddress::read($remote)
            ->filter(static fn (RepositoryAddress $address): bool => $address->isAtGithub())
            ->map(self::hostAt(...));
    }

    /**
     * The repository at the address, with its page.
     */
    private static function hostAt(RepositoryAddress $address): RepositoryHost
    {
        $name = __('integrations.label');

        return new RepositoryHost($name, Icon::Github, $address->fullName(), $address->webAddress());
    }
}
