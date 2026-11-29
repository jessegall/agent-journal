<?php

declare(strict_types=1);

namespace App\Scripts\Contracts;

use App\Agents\Enums\AccessType;
use App\Values\ProfileDefinition;

/**
 * Why a profile may not run an instruction of its script: a host action against its host scope, an object read
 * against its read entitlement, a keyword's effects against its host scope; none when it may.
 */
interface InstructionRefusals
{
    /**
     * @param  list<AccessType>  $accesses
     */
    public function ofHostAction(ProfileDefinition $profile, string $name, array $accesses): string|null;

    public function ofRead(ProfileDefinition $profile, string $object, string $member): string|null;

    public function ofKeyword(ProfileDefinition $profile, string $keyword): string|null;
}
