<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Support;

use App\Bus\Contracts\JournalCommandDispatcher;
use App\Bus\Enums\CommandEntry;
use Domain\Integrations\Commands\HandOverGithubLogin\HandOverGithubLoginCommand;
use Domain\Integrations\Dtos\VerifiedCredential;

/**
 * The step that hands a sealed GitHub login over to the handover waiting on its code, run as the journal.
 */
final readonly class GithubLoginHandover
{
    public function __construct(private JournalCommandDispatcher $dispatchers, private string $codeDigest) {}

    public function __invoke(VerifiedCredential $credential): void
    {
        $handOver = new HandOverGithubLoginCommand(codeDigest: $this->codeDigest, credential: $credential);

        $this->dispatchers->runAsJournal(CommandEntry::GithubHandover, 'github handover', $handOver);
    }
}
