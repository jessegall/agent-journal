<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Storage\Exceptions;

use App\Deprecated\Sessions\States\ProfileState;
use App\Deprecated\States\StateTypeCatalogue;
use UnexpectedValueException;

/**
 * A stored stack whose bottom is missing, not first, repeated or of another type than the one profile state.
 *
 * @deprecated
 */
final class InvalidBottomState extends UnexpectedValueException
{
    public static function missing(): self
    {
        return new self('The stored stack has no bottom state as its first frame.');
    }

    public static function repeated(string $frameId): self
    {
        return new self("The stored stack has a second bottom state in frame {$frameId}.");
    }

    public static function ofAnotherType(string $typeKey): self
    {
        $expected = StateTypeCatalogue::keyOf(ProfileState::class);

        return new self("The stored stack's bottom state is {$typeKey}, but every stack's bottom is {$expected}.");
    }
}
