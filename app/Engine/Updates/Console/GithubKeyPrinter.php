<?php

declare(strict_types=1);

namespace App\Engine\Updates\Console;

use App\Engine\Domains\DomainRegistry;
use App\Engine\Updates\Contracts\GithubKeySource;
use Illuminate\Console\Command;
use Override;

/**
 * Prints the GitHub key of an owner of the journal, for the scripts that download private code; fails without one.
 */
final class GithubKeyPrinter extends Command
{
    /**
     * {@inheritDoc}
     */
    protected $signature = 'journal:github-key';

    /**
     * Names the command with its text.
     */
    #[Override]
    protected function configure(): void
    {
        $this->setDescription(__('core.engine.updates.console.github_key_printer.description'));
    }

    /**
     * Prints the key of the first listed domain that has one, on or off, and gives success; failure when none has.
     */
    public function handle(DomainRegistry $domains): int
    {
        foreach ($domains->listed() as $domain) {
            if (! $domain instanceof GithubKeySource) {
                continue;
            }

            foreach ($domain->githubKey() as $key) {
                $this->line($key);

                return self::SUCCESS;
            }
        }

        return self::FAILURE;
    }
}
