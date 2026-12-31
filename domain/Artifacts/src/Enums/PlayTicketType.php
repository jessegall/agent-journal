<?php

declare(strict_types=1);

namespace Domain\Artifacts\Enums;

/**
 * Which address of the door a one-time code opens: the page around a playing screen, or the frame in it.
 */
enum PlayTicketType: string
{
    case Page = 'page';
    case Frame = 'frame';
}
