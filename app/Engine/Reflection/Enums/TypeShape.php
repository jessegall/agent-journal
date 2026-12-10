<?php

declare(strict_types=1);

namespace App\Engine\Reflection\Enums;

/**
 * The shape of a declared PHP type: one name (nullable or not), a union of types, or an intersection of classes.
 *
 * @deprecated
 */
enum TypeShape: string
{
    case Named = 'named';
    case Union = 'union';
    case Intersection = 'intersection';
}
