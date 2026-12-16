<?php

declare(strict_types=1);

namespace App\Engine\Docker\Support\Protobuf;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * How a protobuf field writes its value: a number, eight or four fixed bytes, or bytes with their length before them.
 */
enum WireType: int
{
    use ComparesSelf;

    case Varint = 0;

    case Fixed64 = 1;

    case LengthDelimited = 2;

    case Fixed32 = 5;
}
