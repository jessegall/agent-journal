<?php

declare(strict_types=1);

namespace Domain\Machines\Enums;

/**
 * The word of a request the order key signs. It is signed before the text and never sent.
 */
enum SignedRequest: string
{
    case Yes = 'yes';
    case Program = 'program';
}
