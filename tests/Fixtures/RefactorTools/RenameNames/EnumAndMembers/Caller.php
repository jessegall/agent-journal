<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\RenameNames\EnumAndMembers;

use Tests\Fixtures\RefactorTools\RenameNames\EnumAndMembers\Target\Kind;

/**
 * Uses the enum and has names that spell its word.
 */
final class Caller
{
    /**
     * Holds the kind of the call.
     */
    public function __construct(private Kind $kind) {}

    /**
     * Gives the kind that is held.
     */
    public function kindOf(): Kind
    {
        return $this->kind;
    }

    /**
     * Whether a kind is a read, as $kind says.
     *
     * @param  Kind  $kind  the kind to check
     */
    public function isRead(Kind $kind): bool
    {
        return $kind === Kind::Read || $this->kindOf() === Kind::Read;
    }
}
