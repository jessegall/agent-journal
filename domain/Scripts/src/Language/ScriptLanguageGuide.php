<?php

declare(strict_types=1);

namespace Domain\Scripts\Language;

use App\Engine\Scripting\Contracts\ScriptKeyword;
use App\Engine\Scripting\ScriptRegistry;
use App\Engine\States\Enums\HookType;
use Illuminate\Container\Container;

/**
 * The script language in one page, as an agent reads it before it writes a script.
 */
final readonly class ScriptLanguageGuide
{
    /**
     * The guide, with a line for each statement the enabled domains add and the hooks a script can handle today.
     */
    public static function text(): string
    {
        $registry = Container::getInstance()->make(ScriptRegistry::class);
        $statementLines = array_map(self::lineOf(...), $registry->keywords());
        $statements = implode("\n", $statementLines);
        $names = array_column(HookType::cases(), 'name');
        $hooks = implode(', ', $names);

        return __('scripts.language.guide.text', ['statements' => $statements, 'hooks' => $hooks]);
    }

    /**
     * The guide's line about one statement.
     */
    private static function lineOf(ScriptKeyword $keyword): string
    {
        return "- {$keyword->help()}";
    }
}
