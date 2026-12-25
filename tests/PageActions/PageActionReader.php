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

        foreach (self::recordsIn($values) as $record) {
            $action = self::actionOf($record);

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

        foreach (self::recordsIn($values) as $record) {
            if (array_keys($record) === ['mark'] && is_string($record['mark'])) {
                $marks[] = $record['mark'];
            }
        }

        return array_values(array_unique($marks));
    }

    /**
     * The action the record is: a button or an item that writes, or a form.
     *
     * @param  array<array-key, mixed>  $record
     * @return PressedAction|null
     */
    private static function actionOf(array $record): PressedAction|null
    {
        if (isset($record['fields'], $record['url'], $record['submit'])) {
            return new PressedAction('post', $record['url'], self::valuesOf($record['fields']));
        }

        $writes = isset($record['method'], $record['href']) && in_array($record['method'], ['post', 'patch', 'delete'], true);

        if (! $writes || isset($record['disabledReason'])) {
            return null;
        }

        return new PressedAction($record['method'], $record['href'], only: $record['only'] ?? []);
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
     * Every array within the values, the values themselves among them.
     *
     * @param  array<array-key, mixed>  $values
     * @return iterable<array<array-key, mixed>>
     */
    private static function recordsIn(array $values): iterable
    {
        yield $values;

        foreach ($values as $value) {
            if (is_array($value)) {
                yield from self::recordsIn($value);
            }
        }
    }
}
