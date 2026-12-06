<?php

declare(strict_types=1);

namespace App\Http\Agents;

use App\Access\Contracts\AuthoritySource;
use App\Access\Dtos\StartProfileAuthority;
use App\Agents\Exceptions\CredentialRefused;
use App\Profiles\Exceptions\ProfileMissing;
use App\Profiles\ProfileKey;
use App\Sessions\Contracts\ProfileRepository;
use App\Sessions\Exceptions\ProfileRetired;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * Loads the admitted profile revision an agent's start was pinned to; any reason it cannot is the same refused
 * credential, so a reply never says whether a profile exists.
 */
final readonly class StartProfileAdmission
{
    public function __construct(private ProfileRepository $profiles) {}

    public function admit(ProfileKey $profileKey, int $revision): AuthoritySource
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
