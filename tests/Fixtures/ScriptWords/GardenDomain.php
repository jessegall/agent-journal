<?php

declare(strict_types=1);

namespace Tests\Fixtures\ScriptWords;

use App\Engine\Domains\Attributes\Registers;

/**
 * A domain that names its words.
 */
#[Registers(extensions: [ShoutKeyword::class, SharedKeyword::class, WeatherTrigger::class])]
final readonly class GardenDomain
{}
