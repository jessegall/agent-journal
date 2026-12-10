<?php

declare(strict_types=1);

namespace Domain\Scripts\Contracts;

use App\Deprecated\Shell\Enums\ShellAccess;

/**
 * Why the caller may not run an instruction of its script: a host action against its host scope, an object read
 * against its read entitlement, a keyword's effects against its host scope; none when it may.
 *
 * @deprecated
 */
interface InstructionRefusalValidator
{
    /**
     * @param  list<ShellAccess>  $accesses
     */
    public function ofHostAction(string $name, array $accesses): string|null;

    /**
     * Why the caller may not read the object's member, or null when its read entitlement allows it.
     */
    public function ofRead(string $object, string $member): string|null;

    /**
     * Why the caller may not run the keyword, or null when its host scope allows every effect the keyword has.
     */
    public function ofKeyword(string $keyword): string|null;
}
