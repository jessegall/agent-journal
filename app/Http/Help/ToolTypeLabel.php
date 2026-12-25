<?php

declare(strict_types=1);

namespace App\Http\Help;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Mcp\ToolSchema;
use Illuminate\Support\Number;

/**
 * Says in a few words what a field of a tool holds, with its limits, such as number, 0 to 50.
 */
final readonly class ToolTypeLabel
{
    /**
     * What the field holds.
     */
    public static function of(ToolSchema $schema): string
    {
        $shapes = count($schema->shapes());

        if ($shapes > 0) {
            return __('core.http.help.tool_type.one_of', ['count' => $shapes]);
        }

        $words = $schema->item()
            ->map(self::listOf(...))
            ->getOrElse(self::wordsOf($schema));

        return implode([$words, ...self::limitsOf($schema)]);
    }

    /**
     * The words for each type it takes, such as number or text.
     */
    private static function wordsOf(ToolSchema $schema): string
    {
        $fields = count($schema->fields());

        if ($fields > 0) {
            return trans_choice('core.http.help.tool_type.object_of', $fields);
        }

        $words = array_unique(array_map(self::wordOf(...), $schema->types()));

        return implode(__('core.http.help.tool_type.or'), $words);
    }

    /**
     * The word for one type.
     */
    private static function wordOf(string $type): string
    {
        return match ($type) {
            'integer', 'number' => __('core.http.help.tool_type.number'),
            'boolean' => __('core.http.help.tool_type.yes_or_no'),
            'object' => __('core.http.help.tool_type.object'),
            'array' => __('core.http.help.tool_type.list'),
            default => __('core.http.help.tool_type.text'),
        };
    }

    /**
     * The words for a list of the items.
     */
    private static function listOf(ToolSchema $item): string
    {
        return match (true) {
            $item->isNumber() => __('core.http.help.tool_type.numbers'),
            $item->isObject() || $item->shapes() !== [] => __('core.http.help.tool_type.objects'),
            $item->isList() => __('core.http.help.tool_type.lists'),
            default => __('core.http.help.tool_type.texts'),
        };
    }

    /**
     * The limits behind a comma; none for a field without one.
     *
     * @param  ToolSchema  $schema
     * @return Option<string>
     */
    private static function limitsOf(ToolSchema $schema): Option
    {
        $lowest = self::limitOf($schema, ['minimum', 'minLength', 'minItems']);
        $highest = self::limitOf($schema, ['maximum', 'maxLength', 'maxItems']);

        return match (true) {
            $lowest->isDefined() && $highest->isDefined() => new Some(__('core.http.help.tool_type.between', [
                'lowest' => $lowest->get(),
                'highest' => $highest->get(),
            ])),
            $lowest->isDefined() => new Some(__('core.http.help.tool_type.at_least', ['count' => $lowest->get()])),
            $highest->isDefined() => new Some(__('core.http.help.tool_type.at_most', ['count' => $highest->get()])),
            default => new None(),
        };
    }

    /**
     * The first of the limits it has, such as 4,000; none when it has none of them.
     *
     * @param  ToolSchema  $schema
     * @param  list<string>  $keywords
     * @return Option<string>
     */
    private static function limitOf(ToolSchema $schema, array $keywords): Option
    {
        $found = array_find($keywords, static fn (string $keyword): bool => $schema->limitOf($keyword)->isDefined());

        return Option::fromValue($found)
            ->flatMap($schema->limitOf(...))
            ->map(static fn (int $limit): string => (string) Number::format($limit));
    }
}
