<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\EnumArguments\Paint;

/**
 * The colours a fixture door can have.
 */
enum DoorColour: string
{
    case Red = 'red';
    case Blue = 'blue';
}
