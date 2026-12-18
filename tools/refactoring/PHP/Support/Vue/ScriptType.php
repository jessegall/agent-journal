<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support\Vue;

use App\Engine\Options\Option;
use App\Engine\Parsing\MatchRemover;

/**
 * A TypeScript type as it is written in one file, whose imports and declarations give its names.
 */
final readonly class ScriptType
{
    /**
     * @param  string  $written  the type, such as `AgentData | null`
     * @param  string  $path  the file it is written in, from the project's folder
     */
    public function __construct(
        public string $written,
        public string $path,
    ) {}

    /**
     * The type without null and undefined.
     */
    public function present(): self
    {
        $members = array_filter(ScriptText::split($this->written, '|'), self::isPresentMember(...));

        return new self(implode(' | ', $members), $this->path);
    }

    /**
     * Whether a member of the type is a type a value has, and not null, undefined or empty.
     */
    private static function isPresentMember(string $member): bool
    {
        return ! in_array($member, ['null', 'undefined'], true) && Option::fromValue($member)->isDefined();
    }

    /**
     * The types this one names, without those of the language.
     *
     * @return list<string>
     */
    public function names(): array
    {
        $withoutTexts = MatchRemover::remove('/"[^"]*"|\'[^\']*\'|[\w$]+\??(?=\s*:)/', $this->written);

        preg_match_all('/(?<![\w.$])[A-Z]\w*/', $withoutTexts, $names);

        return array_values(array_unique(array_diff($names[0], [
            'Array',
            'Record',
            'Partial',
            'Pick',
            'Omit',
            'Exclude',
            'NonNullable',
        ])));
    }
}
