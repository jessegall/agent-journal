<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\HoldGithubCredential;

use App\Actors\ActorReference;
use App\Bus\Command;
use Domain\Integrations\Dtos\VerifiedCredential;

/**
 * The owner's GitHub account holds a verified, sealed credential: connected anew, or its old credential replaced and
 * erased. Only connecting with a pasted token and a GitHub CLI handover run it.
 *
 * @extends Command<string>
 */
final readonly class HoldGithubCredentialCommand extends Command
{
    public function __construct(public ActorReference $owner, public VerifiedCredential $credential) {}
}
