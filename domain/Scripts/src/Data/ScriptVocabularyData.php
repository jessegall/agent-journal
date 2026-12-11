<?php

declare(strict_types=1);

namespace Domain\Scripts\Data;

use App\Engine\States\Enums\HookMoment;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The words of the script language the editor highlights and completes: its keywords and the hook moments a handler
 * names after ON.
 */
#[TypeScript]
final class ScriptVocabularyData extends Data
{
    /**
     * The statements and parts of a handler the parser reads.
     */
    private const array KEYWORDS = [
        'ON',
        'EVENT',
        'IF',
        'ELSE',
        'END',
        'YIELD',
        'STOP',
        'RUN',
        'REQUIRE',
        'DISPATCH',
    ];

    /**
     * @param  list<string>  $keywords
     * @param  list<string>  $hooks
     */
    public function __construct(
        public readonly array $keywords,
        public readonly array $hooks,
    ) {}

    /**
     * The language as the parser reads it today.
     */
    public static function ofLanguage(): self
    {
        $hooks = array_map(self::nameOf(...), HookMoment::cases());

        return self::from(['keywords' => self::KEYWORDS, 'hooks' => $hooks]);
    }

    /**
     * The name a script gives a hook moment.
     */
    private static function nameOf(HookMoment $moment): string
    {
        return $moment->name;
    }
}
