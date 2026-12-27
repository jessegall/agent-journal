<?php

declare(strict_types=1);

namespace Domain\Terminals\Enums;

/**
 * What a waiter does with an answer that is not the line of a waiting message.
 */
enum WaiterAction: string
{
    /**
     * It interrupts the driver's turn with Escape; no line comes with it.
     */
    case Interrupt = 'interrupt';

    /**
     * It types the line for the driver's user, which sets the model, the effort or the window and starts no turn.
     */
    case TypeSetting = 'settings';
}
