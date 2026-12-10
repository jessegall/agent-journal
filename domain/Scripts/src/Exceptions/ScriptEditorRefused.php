<?php

declare(strict_types=1);

namespace Domain\Scripts\Exceptions;

use App\Deprecated\Bus\Contracts\CommandRefusal;
use RuntimeException;

/** A script editor or its grant cannot be used for this change. 
 * @deprecated
 */
final class ScriptEditorRefused extends RuntimeException implements CommandRefusal
{
    public static function notBound(): self
    {
        return new self('This agent has no active script editor for that profile.');
    }

    public static function savePermissionExpired(): self
    {
        return new self('Save permission expired. Ask the owner to approve saving the current working version.');
    }
}
