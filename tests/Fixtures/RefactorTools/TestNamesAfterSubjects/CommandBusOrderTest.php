<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\TestNamesAfterSubjects;

use App\Bus\Contracts\CommandBus;
use Tests\Support\Entries\Attributes\TestsMachinery;

/**
 * Starts with the engine class it proves, then the part it proves.
 */
#[TestsMachinery(CommandBus::class)]
final class CommandBusOrderTest {}
