<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Agents;

use App\Deprecated\Access\Contracts\AuthoritySource;
use App\Deprecated\Access\Dtos\StartProfileAuthority;
use App\Agents\Exceptions\CredentialRefused;
use App\Deprecated\Sessions\Contracts\AgentProfileReader;
use App\Deprecated\Sessions\Exceptions\ProfileMissing;
use App\Deprecated\Sessions\Exceptions\ProfileRetired;
use App\Deprecated\Sessions\Support\StartProfileKey;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * Loads the admitted profile revision an agent's start was pinned to, or none for a start without a profile; any
 * reason it cannot is the same refused credential, so a reply never says whether a profile exists.
 *
 * @deprecated
 */
final readonly class StartProfileAdmission
{
    public function __construct(private AgentProfileReader $profiles) {}

    public function admit(StartProfileKey|null $profileKey, int|null $revision): AuthoritySource
    {
        if ($profileKey === null || $revision === null) {
            return new StartProfileAuthority();
        }

        try {
            return new StartProfileAuthority(
                $this->profiles->admittedPin($profileKey, $revision),
            );
        } catch (ProfileRetired|ProfileMissing|ModelNotFoundException $cause) {
            throw CredentialRefused::profileMismatched(previous: $cause);
        }
    }
}
