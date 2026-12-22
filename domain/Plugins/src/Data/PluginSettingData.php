<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use Domain\Plugins\Enums\PluginSettingType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One setting of a project's plugin as the page edits it: its key, its type, the value it has now and, for a choice,
 * the values it allows.
 */
#[TypeScript]
final class PluginSettingData extends JournalData
{
    /**
     * @param  string  $key
     * @param  PluginSettingType  $type
     * @param  bool|int|string|list<string>  $value
     * @param  list<string>  $choices
     */
    public function __construct(
        public readonly string $key,
        public readonly PluginSettingType $type,
        public readonly bool|int|string|array $value,
        public readonly array $choices,
    ) {}
}
