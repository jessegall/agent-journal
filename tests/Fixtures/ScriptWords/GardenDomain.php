<?php

declare(strict_types=1);

namespace Tests\Fixtures\ScriptWords;

use App\Engine\Domains\Contracts\ExtensionProvider;

/**
 * A domain that names its words.
 */
final readonly class GardenDomain implements ExtensionProvider
{
    public function extensions(): array
    {
        return [ShoutKeyword::class, SharedKeyword::class, WeatherTrigger::class];
    }
}
