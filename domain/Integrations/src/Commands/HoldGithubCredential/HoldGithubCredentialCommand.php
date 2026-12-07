<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\HoldGithubCredential;

use App\Actors\ActorReference;
use App\Bus\Attributes\HandledBy;
use App\Support\Data\RecordIdentity;
use Domain\Integrations\Dtos\VerifiedCredential;
use Domain\Integrations\IntegrationCommand;

/**
 * The owner's GitHub account holds a verified, sealed credential: connected anew, or its old credential replaced and
 * erased. Only connecting with a pasted token and a GitHub CLI handover run it.
 *
 * @extends IntegrationCommand<RecordIdentity>
 */
#[HandledBy(HoldGithubCredentialHandler::class)]
final readonly class HoldGithubCredentialCommand extends IntegrationCommand
{
    public function __construct(public ActorReference $owner, public VerifiedCredential $credential) {}
}
