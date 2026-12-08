<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\HandOverGithubLogin;

use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Attributes\HandledBy;
use App\Bus\Enums\CommandEntry;
use App\Support\Data\RecordIdentity;
use Domain\Integrations\Dtos\VerifiedCredential;
use Domain\Integrations\IntegrationCommand;

/**
 * A handover's script hands the GitHub CLI's login over with its one-time code, run as the journal for exactly this:
 * the waiting handover of that code connects its owner's account with the credential sealed for them, and the code
 * is spent.
 *
 * @extends IntegrationCommand<RecordIdentity>
 */
#[HandledBy(HandOverGithubLoginHandler::class)]
#[CommandEntryAttribute(CommandEntry::GithubHandover, 'github handover')]
final readonly class HandOverGithubLoginCommand extends IntegrationCommand
{
    public function __construct(public VerifiedCredential $credential, public string $codeDigest) {}
}
