<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What a plugin waits for: the word on its button and the page that does it.
 */
#[TypeScript]
final class PluginStepData extends JournalData
{
    public function __construct(public readonly string $label, public readonly string $href) {}
}
