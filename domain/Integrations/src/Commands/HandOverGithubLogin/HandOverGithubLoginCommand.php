<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\HandOverGithubLogin;

use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Command;
use App\Bus\Enums\CommandEntry;
use Domain\Integrations\Dtos\VerifiedCredential;

/**
 * A handover's script hands the GitHub CLI's login over with its one-time code, run as the journal for exactly this:
 * the waiting handover of that code connects its owner's account with the credential sealed for them, and the code
 * is spent.
 *
 * @extends Command<string>
 */
#[CommandEntryAttribute(CommandEntry::GithubHandover)]
final readonly class HandOverGithubLoginCommand extends Command
{
    public function __construct(public string $codeDigest, public VerifiedCredential $credential) {}
}
