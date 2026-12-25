<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\SignIns\Contracts\SignInLine;
use Override;

/**
 * The sign-in of the GitHub command line, which one line in a terminal takes over.
 */
final readonly class GithubSignInLine implements SignInLine
{
    public const string SERVICE_NAME = 'GitHub';

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function script(): string
    {
        return dirname(__DIR__, 2).'/resources/terminal/lib/github-sign-in.sh';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function canBeLookedFor(): bool
    {
        return false;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function nothingFound(): string
    {
        return __('integrations.github_line.nothing_found');
    }
}
