<?php

declare(strict_types=1);

namespace Domain\Scripts\Language;

use App\Engine\States\Enums\HookType;

/**
 * The script language in one page, as an agent reads it before it writes a script.
 */
final readonly class ScriptLanguageGuide
{
    /**
     * The guide, with the hooks a script can handle today.
     */
    public static function text(): string
    {
        $names = array_column(HookType::cases(), 'name');
        $hooks = implode(', ', $names);

        return __('scripts.language.guide.text', ['hooks' => $hooks]);
    }
}
