<?php

declare(strict_types=1);

namespace Tests\Fixtures\RecordTypeNames;

use App\Engine\Domains\Attributes\Registers;

/**
 * The owner of the record type shelf.
 */
#[Registers(models: ['shelf' => Shelf::class])]
final class ShelvesDomain
{}
