<?php

declare(strict_types=1);

namespace Domain\Plugins\Dto;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Illuminate\Support\Str;

/**
 * The rules of a checker, as the plugin describes them in a file of its package. A package is untrusted, so any part of
 * an unknown shape is left out, and a rule it does not describe goes by its id.
 */
final readonly class RuleBook
{
    /**
     * The most characters of one text of a rule.
     */
    private const int TEXT_LIMIT = 2000;

    /**
     * @param  array<array-key, mixed>  $rules  each rule as written, by its id
     * @param  array<array-key, mixed>  $skills  the title of each skill, by its name
     */
    private function __construct(private array $rules, private array $skills) {}

    /**
     * The book of a plugin that describes no rule.
     */
    public static function blank(): self
    {
        return new self([], []);
    }

    /**
     * The rules the text describes.
     */
    public static function fromJson(string $json): self
    {
        $written = json_decode($json, true);

        return new self(self::listIn($written, 'rules'), self::listIn($written, 'skills'));
    }

    /**
     * The rule the checker reports under the id.
     */
    public function ruleOf(string $code): RuleDescription
    {
        $written = $this->rules[$code] ?? [];
        $undescribed = RuleDescription::undescribed($code);

        if (! is_array($written)) {
            return $undescribed;
        }

        $name = self::textIn($written, 'name')->getOrElse($undescribed->name);
        $skill = self::textIn($written, 'skill')->map($this->skillOf(...));

        return new RuleDescription(
            $code,
            $name,
            self::textIn($written, 'meaning'),
            self::textIn($written, 'repair'),
            $skill,
            self::textIn($written, 'wrong'),
            self::textIn($written, 'right'),
        );
    }

    /**
     * The name of the rule the checker reports under the id.
     */
    public function nameOf(string $code): string
    {
        return $this->ruleOf($code)->name;
    }

    /**
     * The skill with the name, by its title when the book gives one.
     */
    private function skillOf(string $key): RuleSkill
    {
        return new RuleSkill($key, self::textIn($this->skills, $key)->getOrElse($key));
    }

    /**
     * The list written under the name; empty for anything else.
     *
     * @param  mixed  $written
     * @param  string  $name
     * @return array<array-key, mixed>
     */
    private static function listIn(mixed $written, string $name): array
    {
        if (! is_array($written) || ! is_array($written[$name] ?? null)) {
            return [];
        }

        return $written[$name];
    }

    /**
     * The text written under the name; none for anything else.
     *
     * @param  array<array-key, mixed>  $written
     * @param  string  $name
     * @return Option<string>
     */
    private static function textIn(array $written, string $name): Option
    {
        $text = $written[$name] ?? null;

        if (! is_string($text)) {
            return new None();
        }

        return Option::fromValue(Str::limit($text, self::TEXT_LIMIT));
    }
}
