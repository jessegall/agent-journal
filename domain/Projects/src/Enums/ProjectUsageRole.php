<?php

declare(strict_types=1);

namespace Domain\Projects\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What a name does at one place where it stands.
 */
#[TypeScript]
enum ProjectUsageRole: string
{
    case Definition = 'definition';
    case Import = 'import';
    case New = 'new';
    case Type = 'type';
    case Extends = 'extends';
    case Trait = 'trait';
    case Attribute = 'attribute';
    case StaticCall = 'static_call';
    case Call = 'call';
    case Access = 'access';
    case Named = 'named';
}
