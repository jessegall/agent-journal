<?php

declare(strict_types=1);

namespace App\Http\Enums;

/**
 * How a field of a creation form is typed: on one line or over several.
 */
enum CreationFieldType: string
{
    case Text = 'text';
    case Multiline = 'multiline';
    case Choices = 'choices';
    case Entries = 'entries';
}
