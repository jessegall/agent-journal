<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\TestNamesAfterSubjects;

use App\Bus\Contracts\CommandBus;
use Tests\Support\Entries\Attributes\TestsMachinery;

/**
 * Named for its topic instead of the engine class it proves.
 */
#[TestsMachinery(CommandBus::class)]
final class OrderedDispatchTest {}
