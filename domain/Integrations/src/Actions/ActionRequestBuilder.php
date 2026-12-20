<?php

declare(strict_types=1);

namespace Domain\Integrations\Actions;

use Domain\Integrations\Data\ActionFieldData;
use Domain\Integrations\Data\IntegrationActionData;
use Domain\Integrations\Data\PreparedRequestData;
use Domain\Integrations\Enums\ActionPosition;
use Domain\Integrations\Exceptions\ActionRefused;

/**
 * Puts the arguments of an action in the places its owner reviewed. An argument never chooses its own place, so none can
 * change where the request goes or how it signs in.
 */
final readonly class ActionRequestBuilder
{
    /**
     * Characters no value of a path or a header holds: each starts another part of the request.
     */
    private const string CONTROL_CHARACTERS = '/[\x00-\x1F\x7F]/';

    /**
     * One step of a path: anything but nothing, or the points that lead to another folder.
     */
    private const string STEP = '/\A(?!\.{1,2}\z).+\z/s';

    /**
     * The request of the action with the arguments.
     *
     * @param  IntegrationActionData  $action
     * @param  array<array-key, mixed>  $arguments
     * @return PreparedRequestData
     *
     * @throws ActionRefused for an argument that is missing, unknown or does not fit
     */
    public function build(IntegrationActionData $action, array $arguments): PreparedRequestData
    {
        $schema = self::schemaOf($action, $arguments);

        ArgumentValidator::assertFits($arguments, $schema);

        $values = [
            'method' => $action->method,
            'format' => $action->format,
            'target' => $action->target,
            'query' => [],
        ];

        foreach ($action->fields as $field) {
            if (array_key_exists($field->name, $arguments)) {
                $values = self::withValue($values, $field, $arguments[$field->name]);
            }
        }

        return PreparedRequestData::from($values);
    }

    /**
     * What the action takes as a schema; an action without arguments takes an empty object.
     *
     * @param  IntegrationActionData  $action
     * @param  array<array-key, mixed>  $arguments
     * @return array<string, mixed>
     *
     * @throws ActionRefused
     */
    private static function schemaOf(IntegrationActionData $action, array $arguments): array
    {
        $schema = $action->inputSchema();

        if ($schema['properties'] === [] && $arguments !== []) {
            throw ActionRefused::argument([array_key_first($arguments)]);
        }

        return $schema;
    }

    /**
     * The values of the request with the argument in its place.
     *
     * @param  array<string, mixed>  $values
     * @param  ActionFieldData  $field
     * @param  mixed  $value
     * @return array<string, mixed>
     *
     * @throws ActionRefused
     */
    private static function withValue(array $values, ActionFieldData $field, mixed $value): array
    {
        $name = $field->sentName;

        match ($field->position) {
            ActionPosition::Path => $values['target'] = self::withStep($values['target'], $field, $value),
            ActionPosition::Query => $values['query'] = [...$values['query'], ...self::queryOf($name, $value)],
            ActionPosition::Header => $values['headers'][$name] = self::headerOf($field, $value),
            ActionPosition::Body => $values['body'][$name] = $value,
            ActionPosition::WholeBody => $values['body'] = (array) $value,
        };

        return $values;
    }

    /**
     * The path with the argument as one step of it.
     *
     * @param  string  $path
     * @param  ActionFieldData  $field
     * @param  mixed  $value
     * @return string
     *
     * @throws ActionRefused for a value that would lead to another path
     */
    private static function withStep(string $path, ActionFieldData $field, mixed $value): string
    {
        $step = self::textOf($value);

        if (preg_match(self::STEP, $step) !== 1 || ! self::isWithoutControls($step)) {
            throw ActionRefused::argument([$field->name]);
        }

        return str_replace('{'.$field->sentName.'}', rawurlencode($step), $path);
    }

    /**
     * The name with its value as a query holds them, once for each value of a list.
     *
     * @param  string  $name
     * @param  mixed  $value
     * @return list<string>
     */
    private static function queryOf(string $name, mixed $value): array
    {
        $pairs = [];

        foreach ((array) $value as $one) {
            $pairs[] = rawurlencode($name).'='.rawurlencode(self::textOf($one));
        }

        return $pairs;
    }

    /**
     * The argument as the value of a header.
     *
     * @param  ActionFieldData  $field
     * @param  mixed  $value
     * @return string
     *
     * @throws ActionRefused
     */
    private static function headerOf(ActionFieldData $field, mixed $value): string
    {
        $text = self::textOf($value);

        if (! self::isWithoutControls($text)) {
            throw ActionRefused::argument([$field->name]);
        }

        return $text;
    }

    /**
     * Whether the text has no line breaks or other control characters.
     */
    private static function isWithoutControls(string $text): bool
    {
        return preg_match(self::CONTROL_CHARACTERS, $text) === 0;
    }

    /**
     * The plain value as a text.
     */
    private static function textOf(mixed $value): string
    {
        if (is_bool($value)) {
            return json_encode($value, JSON_THROW_ON_ERROR);
        }

        return (string) $value;
    }
}
