<?php

declare(strict_types=1);

namespace App\Profiles;

use App\Access\Contracts\AuthoritySource;
use App\Access\Contracts\StartProfileAdmission as StartProfileAdmissionContract;
use App\Access\Dtos\StartProfileAuthority;
use App\Agents\Exceptions\CredentialRefused;
use App\Profiles\Data\ProfileKey;
use App\Profiles\Exceptions\ProfileMissing;
use App\Sessions\Contracts\ProfileRepository;
use App\Sessions\Exceptions\ProfileRetired;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * Loads the admitted profile revision an agent's start was pinned to; any reason it cannot is the same refused
 * credential, so a reply never says whether a profile exists.
 */
final readonly class StartProfileAdmission implements StartProfileAdmissionContract
{
    public function __construct(private ProfileRepository $profiles) {}

    public function admit(string $profileKey, int $revision): AuthoritySource
    {
        try {
            return new StartProfileAuthority(
                $this->profiles->admittedPin(ProfileKey::fromString($profileKey), $revision),
            );
        } catch (ProfileRetired|ProfileMissing|ModelNotFoundException $cause) {
            throw CredentialRefused::profileMismatched(previous: $cause);
        }
    }
}
