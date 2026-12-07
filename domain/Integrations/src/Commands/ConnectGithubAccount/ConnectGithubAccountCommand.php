<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\ConnectGithubAccount;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Support\Data\RecordIdentity;
use Domain\Integrations\Dtos\VerifiedCredential;
use Domain\Integrations\IntegrationCommand;
use Domain\Integrations\Policies\IntegrationPolicy;

/**
 * Connects the owner's GitHub account with a credential GitHub confirmed and the journal sealed before this command, or
 * replaces the credential of the account already connected; the token itself never travels through the bus.
 *
 * @extends IntegrationCommand<RecordIdentity>
 */
#[HandledBy(ConnectGithubAccountHandler::class)]
#[Authorize(IntegrationPolicy::class, AccessType::Create)]
final readonly class ConnectGithubAccountCommand extends IntegrationCommand
{
    public function __construct(public VerifiedCredential $credential) {}
}
