<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\FactAttributes;

use Tests\Fixtures\RefactorTools\FactAttributes\Part;

/**
 * One part.
 */
#[Part('lamps.socket', 'top', 'side', isLoose: true)]
final class Socket
{
}
