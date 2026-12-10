<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\HoldGithubCredential;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Support\Data\RecordIdentity;
use Domain\Integrations\Dtos\VerifiedCredential;
use Domain\Integrations\IntegrationCommand;

/**
 * The owner's GitHub account holds a verified, sealed credential: connected anew, or its old credential replaced and
 * erased. Only connecting with a pasted token and a GitHub CLI handover run it.
 *
 * @extends IntegrationCommand<RecordIdentity>
 *
 * @deprecated
 */
final readonly class HoldGithubCredentialCommand extends IntegrationCommand
{
    public function __construct(public ActorReference $owner, public VerifiedCredential $credential) {}
}
