<?php

declare(strict_types=1);

namespace App\Scripts\Contracts;

use App\Agents\Enums\AccessType;
use App\Profiles\Dtos\ProfileDefinition;

/**
 * Why a profile may not run an instruction of its script: a host action against its host scope, an object read
 * against its read entitlement, a keyword's effects against its host scope; none when it may.
 */
interface InstructionRefusalCheck
{
    /**
     * @param  list<AccessType>  $accesses
     */
    public function ofHostAction(ProfileDefinition $profile, string $name, array $accesses): string|null;

    /**
     * Why the profile may not read the object's member, or null when its read entitlement allows it.
     */
    public function ofRead(ProfileDefinition $profile, string $object, string $member): string|null;

    /**
     * Why the profile may not run the keyword, or null when its host scope allows every effect the keyword has.
     */
    public function ofKeyword(ProfileDefinition $profile, string $keyword): string|null;
}
