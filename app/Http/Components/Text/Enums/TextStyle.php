<?php

declare(strict_types=1);

namespace App\Http\Components\Text\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
enum TextStyle: string
{
    case Plain = 'plain';
    case Heading = 'heading';
    case Muted = 'muted';
    case Badge = 'badge';
    case Code = 'code';
    case KeyHint = 'keyHint';
    case Paragraph = 'paragraph';
    case Time = 'time';
    case ZonedTime = 'zoned-time';
    case Chip = 'chip';
    case Icon = 'icon';
    case Driver = 'driver';
    case Service = 'service';
    case ServiceLarge = 'service-large';
    case Bullet = 'bullet';
    case Spoken = 'spoken';
}
