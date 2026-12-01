<?php

declare(strict_types=1);

namespace App\Connections\Integrations\Declarations;

use App\Connections\Integrations\ManifestFields;
use App\Connections\Integrations\Values\EndpointTemplate;
use App\Settings\Enums\ActionMethod;

/**
 * One operation the shared provider runs with no wrapper: the capability it needs, its inputs, its request and the
 * public values it reads from the answer.
 */
final readonly class ActionDeclaration
{
    /**
     * @param  list<ActionInput>  $inputs
     * @param  array<array-key, mixed>  $body  the request body as declared; inputs are bound into it as data
     * @param  list<ActionOutput>  $outputs
     * @param  string  $itemsPointer  where a list's items sit in the answer, as a JSON pointer; empty for the whole answer
     */
    private function __construct(
        public string $key,
        public string $capability,
        public array $inputs,
        public EndpointTemplate $endpoint,
        public ActionMethod $method,
        public array $body,
        public array $outputs,
        public bool $answersList,
        public string $itemsPointer,
    ) {}

    /**
     * @param  list<string>  $capabilities
     */
    public static function read(ManifestFields $fields, AddressDeclaration $addresses, array $capabilities): self
    {
        $fields->onlyMembers(['key', 'capability', 'inputs', 'endpoint', 'body', 'outputs', 'list', 'items']);
        $capability = $fields->string('capability');

        if (! in_array($capability, $capabilities, true)) {
            throw $fields->refusal('capability', 'the module declares no such capability');
        }

        $endpoint = $fields->object('endpoint');
        $endpoint->onlyMembers(['base', 'path', 'method']);
        $outputs = $fields->object('outputs');

        return new self(
            ModuleKeys::operation($fields, 'key'),
            $capability,
            array_map(ActionInput::read(...), $fields->objects('inputs')),
            $addresses->endpointOf($endpoint, 'base', 'path'),
            $endpoint->oneOf('method', ActionMethod::class),
            $fields->has('body') ? $fields->data('body') : [],
            array_map(fn (string $name) => ActionOutput::read($name, $outputs->object($name)), $outputs->names()),
            $fields->has('list') && $fields->boolean('list'),
            $fields->has('items') ? $fields->matching('items', '~^(/[^/]+)+$~', 'a JSON pointer') : '',
        );
    }
}
