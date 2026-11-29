<?php

declare(strict_types=1);

namespace App\Connections\Integrations\Enums;

/**
 * The type of an action's input or output value.
 */
enum ValueType: string
{
    case String = 'string';
    case Uuid = 'uuid';
    case Integer = 'integer';
    case Boolean = 'boolean';
}
