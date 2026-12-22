<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One checkout a plugin can work in, by its id and what a user calls it.
 */
#[TypeScript]
final class PluginCheckoutData extends JournalData
{
    public function __construct(public readonly string $id, public readonly string $label) {}
}
