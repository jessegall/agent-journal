<?php

declare(strict_types=1);

namespace Domain\Integrations\OpenApi;

use Domain\Integrations\Data\ActionFieldData;
use Domain\Integrations\Data\IntegrationActionData;
use Domain\Integrations\Data\IntegrationDefinitionData;
use Domain\Integrations\Data\SignInCredentialData;
use Domain\Integrations\Enums\ActionPosition;
use Domain\Integrations\Enums\SignInType;
use stdClass;

/**
 * Writes the actions of a saved service as an OpenAPI spec that reads back into the same actions. It names how the
 * service signs in and never holds a value of it.
 */
final readonly class SpecificationWriter
{
    /**
     * The version of OpenAPI that is written.
     */
    private const string VERSION = '3.1.0';

    /**
     * The spec of the service with only the actions.
     *
     * @param  string  $name
     * @param  IntegrationDefinitionData  $definition
     * @param  list<IntegrationActionData>  $actions
     * @return array<string, mixed>
     */
    public function write(string $name, IntegrationDefinitionData $definition, array $actions): array
    {
        $paths = [];

        foreach ($actions as $action) {
            $paths[$action->target][strtolower($action->method->value)] = self::operationOf($action);
        }

        return [
            'openapi' => self::VERSION,
            'info' => [
                'title' => $name,
                'version' => '1',
            ],
            'servers' => [['url' => $definition->destination]],
            'components' => ['securitySchemes' => (object) self::schemesOf($definition->signIn)],
            'paths' => (object) $paths,
        ];
    }

    /**
     * The action as an operation. One the service gave no id keeps none, as its method and path name it.
     *
     * @param  IntegrationActionData  $action
     * @return array<string, mixed>
     */
    private static function operationOf(IntegrationActionData $action): array
    {
        $operation = [
            'operationId' => $action->key,
            'summary' => $action->label,
            'security' => self::requirementOf($action->signIn),
            'parameters' => self::parametersOf($action->fields),
        ];

        if ($action->key === "{$action->method->value} {$action->target}") {
            unset($operation['operationId']);
        }

        foreach ($action->description as $description) {
            $operation['description'] = $description;
        }

        return [...$operation, ...self::bodyOf($action)];
    }

    /**
     * Everything the action signs in with as one requirement; empty for a public one.
     *
     * @param  list<SignInCredentialData>  $credentials
     * @return list<array<string, list<string>>>
     */
    private static function requirementOf(array $credentials): array
    {
        if ($credentials === []) {
            return [];
        }

        return [array_fill_keys(array_column($credentials, 'name'), [])];
    }

    /**
     * The ways to sign in by their names.
     *
     * @param  list<SignInCredentialData>  $credentials
     * @return array<string, array<string, string>>
     */
    private static function schemesOf(array $credentials): array
    {
        $schemes = [];

        foreach ($credentials as $credential) {
            $schemes[$credential->name] = self::schemeOf($credential);
        }

        return $schemes;
    }

    /**
     * The scheme of one part of the sign-in.
     *
     * @param  SignInCredentialData  $credential
     * @return array<string, string>
     */
    private static function schemeOf(SignInCredentialData $credential): array
    {
        if ($credential->type->isOneOf(SignInType::Header, SignInType::Query)) {
            return [
                'type' => 'apiKey',
                'in' => $credential->type->value,
                'name' => $credential->field->get(),
            ];
        }

        return [
            'type' => 'http',
            'scheme' => $credential->type->value,
        ];
    }

    /**
     * The arguments that go in the path, the query and the headers.
     *
     * @param  list<ActionFieldData>  $fields
     * @return list<array<string, mixed>>
     */
    private static function parametersOf(array $fields): array
    {
        $parameters = [];

        foreach ($fields as $field) {
            if ($field->position->isOneOf(ActionPosition::Body, ActionPosition::WholeBody)) {
                continue;
            }

            $parameters[] = [
                'name' => $field->sentName,
                'in' => $field->position->value,
                'required' => $field->isRequired,
                'schema' => (object) $field->schema,
            ];
        }

        return $parameters;
    }

    /**
     * The body of the request; empty for an action without one.
     *
     * @param  IntegrationActionData  $action
     * @return array<string, mixed>
     */
    private static function bodyOf(IntegrationActionData $action): array
    {
        $fields = array_values(array_filter(
            $action->fields,
            static fn (ActionFieldData $field): bool => $field->position->isOneOf(
                ActionPosition::Body,
                ActionPosition::WholeBody,
            ),
        ));

        $isRequired = array_any($fields, static fn (ActionFieldData $field): bool => $field->isRequired);

        return $action->format->mediaType()
            ->map(static fn (string $type): array => ['requestBody' => [
                'required' => $isRequired,
                'content' => [$type => ['schema' => self::bodySchemaOf($fields)]],
            ]])
            ->getOrElse([]);
    }

    /**
     * The schema of a body: its one value, or an object of its fields.
     *
     * @param  list<ActionFieldData>  $fields
     * @return array<string, mixed>|stdClass
     */
    private static function bodySchemaOf(array $fields): array|stdClass
    {
        foreach ($fields as $field) {
            if ($field->position->is(ActionPosition::WholeBody)) {
                return (object) $field->schema;
            }
        }

        $required = array_filter($fields, static fn (ActionFieldData $field): bool => $field->isRequired);
        $schemas = array_column($fields, 'schema', 'sentName');

        return [
            'type' => 'object',
            'properties' => (object) array_map(static fn (array $schema): stdClass => (object) $schema, $schemas),
            'required' => array_column($required, 'sentName'),
        ];
    }
}
