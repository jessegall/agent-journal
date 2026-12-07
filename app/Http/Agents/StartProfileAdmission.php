<?php

declare(strict_types=1);

namespace App\Http\Agents;

use App\Access\Contracts\AuthoritySource;
use App\Access\Dtos\StartProfileAuthority;
use App\Agents\Exceptions\CredentialRefused;
use App\Sessions\Contracts\AgentProfileReader;
use App\Sessions\Exceptions\ProfileMissing;
use App\Sessions\Exceptions\ProfileRetired;
use App\Sessions\Support\StartProfileKey;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * Loads the admitted profile revision an agent's start was pinned to; any reason it cannot is the same refused
 * credential, so a reply never says whether a profile exists.
 */
final readonly class StartProfileAdmission
{
    public function __construct(private AgentProfileReader $profiles) {}

    public function admit(StartProfileKey $profileKey, int $revision): AuthoritySource
    {
        try {
            return new StartProfileAuthority(
                $this->profiles->admittedPin($profileKey, $revision),
            );
        } catch (ProfileRetired|ProfileMissing|ModelNotFoundException $cause) {
            throw CredentialRefused::profileMismatched(previous: $cause);
        }
    }
}
