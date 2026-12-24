<?php

declare(strict_types=1);

namespace Tests\PageActions;

/**
 * Finds every action a page offers in the values it sent: its buttons, the items of its menus and the forms they open.
 */
final class PageActionReader
{
    /**
     * What a form sends for a field of which it knows no value.
     */
    private const string TYPED = 'Made up words';

    /**
     * The actions in the values, each address once.
     *
     * @param  array<array-key, mixed>  $values
     * @return array<string, PressedAction>
     */
    public static function actionsIn(array $values): array
    {
        $actions = [];

        foreach (self::partsOf($values) as $part) {
            $action = self::actionOf($part);

            if ($action instanceof PressedAction) {
                $actions["{$action->method} {$action->href}"] ??= $action;
            }
        }

        return $actions;
    }

    /**
     * The marks of the menus the values name, each once.
     *
     * @param  array<array-key, mixed>  $values
     * @return list<string>
     */
    public static function menuMarksIn(array $values): array
    {
        $marks = [];

        foreach (self::partsOf($values) as $part) {
            if (array_keys($part) === ['mark'] && is_string($part['mark'])) {
                $marks[] = $part['mark'];
            }
        }

        return array_values(array_unique($marks));
    }

    /**
     * The action the part is: a button or an item that writes, or a form.
     *
     * @param  array<array-key, mixed>  $part
     * @return PressedAction|null
     */
    private static function actionOf(array $part): PressedAction|null
    {
        if (isset($part['fields'], $part['url'], $part['submit'])) {
            return new PressedAction('post', $part['url'], self::valuesOf($part['fields']));
        }

        $writes = isset($part['method'], $part['href']) && in_array($part['method'], ['post', 'patch', 'delete'], true);

        if (! $writes || isset($part['disabledReason'])) {
            return null;
        }

        return new PressedAction($part['method'], $part['href'], only: $part['only'] ?? []);
    }

    /**
     * What the form sends as it opens, with words in the fields that are empty.
     *
     * @param  list<array<string, mixed>>  $fields
     * @return array<string, mixed>
     */
    private static function valuesOf(array $fields): array
    {
        $values = [];

        foreach ($fields as $field) {
            $firstOption = $field['options'][0]['value'] ?? null;

            $values[$field['name']] = match ($field['type']) {
                'choices' => $field['chosen'] === [] ? array_filter([$firstOption]) : $field['chosen'],
                'choice' => $field['value'] ?? $firstOption,
                'files' => [],
                'toggle', 'time' => $field['value'],
                default => $field['value'] ?? self::TYPED,
            };
        }

        return $values;
    }

    /**
     * Every part with names of its own in the values, the values themselves among them.
     *
     * @param  array<array-key, mixed>  $values
     * @return iterable<array<array-key, mixed>>
     */
    private static function partsOf(array $values): iterable
    {
        yield $values;

        foreach ($values as $value) {
            if (is_array($value)) {
                yield from self::partsOf($value);
            }
        }
    }
}
