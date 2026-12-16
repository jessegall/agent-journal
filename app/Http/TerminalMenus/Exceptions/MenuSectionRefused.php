<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Exceptions;

use App\Http\Enums\CreationFieldType;
use LogicException;

/**
 * A screen requested a section a terminal cannot show.
 */
final class MenuSectionRefused extends LogicException
{
    /**
     * A field of a type a terminal cannot show, such as several lines or a list of entries.
     */
    public static function fieldType(string $name, CreationFieldType $type): self
    {
        return new self("The field {$name} is of the type {$type->value}, which a terminal cannot show.");
    }
}
