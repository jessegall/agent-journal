<?php

declare(strict_types=1);

namespace Domain\Integrations\OpenApi;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Integrations\Data\ActionFieldData;
use Domain\Integrations\Enums\ActionPosition;
use Domain\Integrations\Enums\BodyFormat;
use Domain\Integrations\Exceptions\ActionUnavailable;

/**
 * Reads what an operation of a spec takes: the values in its path, query and headers, and the body of its request.
 */
final readonly class SpecificationFieldReader
{
    /**
     * The most arguments an action takes.
     */
    private const int FIELD_LIMIT = 200;

    /**
     * What the name of a value in the path, the query or a header looks like.
     */
    private const string NAME = '/\A[A-Za-z0-9_.\[\]$@:-]{1,100}\z/';

    /**
     * The argument a body without named fields is given as.
     */
    private const string BODY = 'body';

    /**
     * How a form is written.
     */
    private const string FORM = 'application/x-www-form-urlencoded';

    private SpecificationSchemaReader $schemas;

    public function __construct(private SpecificationDocument $document)
    {
        $this->schemas = new SpecificationSchemaReader($document);
    }

    /**
     * Everything the operation takes.
     *
     * @param  string  $path
     * @param  SpecificationNode  $item  everything of the path
     * @param  SpecificationNode  $operation
     * @return ActionInput
     *
     * @throws ActionUnavailable for a value the journal cannot send
     */
    public function read(string $path, SpecificationNode $item, SpecificationNode $operation): ActionInput
    {
        $parameters = $this->parametersOf($item, $operation);
        $fields = $this->fieldsOf($parameters);

        self::assertPathIsFilled($path, $fields);

        $body = $this->bodyOf($operation, $parameters)->getOrElse(new ActionInput([], BodyFormat::None));
        $fields = self::withBody($fields, $body->fields);

        if (count($fields) > self::FIELD_LIMIT) {
            throw ActionUnavailable::tooLarge();
        }

        return new ActionInput(array_values($fields), $body->format);
    }

    /**
     * The parameters of the path with those of the operation, which replace one of the same name and position.
     *
     * @param  SpecificationNode  $item
     * @param  SpecificationNode  $operation
     * @return list<SpecificationNode>
     */
    private function parametersOf(SpecificationNode $item, SpecificationNode $operation): array
    {
        $named = [];

        foreach ([$item, $operation] as $owner) {
            foreach ($owner->node('parameters')->nodes() as $node) {
                $parameter = $this->document->open($node);
                $identity = [...$parameter->string('in'), ...$parameter->string('name')];

                $named[implode(' ', $identity)] = $parameter;
            }
        }

        return array_values($named);
    }

    /**
     * The argument of a value in the path, the query or a header. None for one the journal sends itself or leaves out, and
     * for what belongs to the body.
     *
     * @param  SpecificationNode  $parameter
     * @return Option<ActionFieldData>
     *
     * @throws ActionUnavailable for a required value the journal cannot send
     */
    private function fieldOf(SpecificationNode $parameter): Option
    {
        if (self::isInBody($parameter) || self::isReservedHeader($parameter)) {
            return new None();
        }

        $schema = $this->schemas->read(self::schemaNodeOf($parameter));
        $isRequired = $parameter->holds('required', true);

        $name = $parameter->string('name')->filter(self::isSendableName(...));
        $position = $parameter->string('in')->flatMap(self::positionNamed(...))->filter(self::isSendable(?, $schema));

        if ($name->isDefined() && $position->isDefined()) {
            return new Some(ActionFieldData::named($name->get(), $position->get(), $isRequired, $schema));
        }

        if ($isRequired) {
            throw ActionUnavailable::parameter();
        }

        return new None();
    }

    /**
     * Whether the parameter belongs to the body of a Swagger request.
     */
    private static function isInBody(SpecificationNode $parameter): bool
    {
        return $parameter->holds('in', 'body') || $parameter->holds('in', 'formData');
    }

    /**
     * Whether the parameter is a header only the journal sets.
     */
    private static function isReservedHeader(SpecificationNode $parameter): bool
    {
        return $parameter->holds('in', ActionPosition::Header->value)
            && $parameter->string('name')->filter(ReservedHeaderRegistry::isReserved(...))->isDefined();
    }

    /**
     * Where the schema of the parameter stands: under its own name, or in the parameter itself for Swagger.
     */
    private static function schemaNodeOf(SpecificationNode $parameter): SpecificationNode
    {
        return $parameter->child('schema')->getOrElse($parameter);
    }

    /**
     * The position with the name.
     *
     * @param  string  $name
     * @return Option<ActionPosition>
     */
    private static function positionNamed(string $name): Option
    {
        return Option::fromValue(ActionPosition::tryFrom($name));
    }

    /**
     * Whether a value in the path, the query or a header may have the name.
     */
    private static function isSendableName(string $name): bool
    {
        return preg_match(self::NAME, $name) === 1;
    }

    /**
     * Whether a request can carry a value of the schema at the position: a plain value anywhere, and a list in the query.
     *
     * @param  ActionPosition  $position
     * @param  array<string, mixed>  $schema
     * @return bool
     */
    private static function isSendable(ActionPosition $position, array $schema): bool
    {
        $types = (array) ($schema['type'] ?? 'string');

        return ! in_array('object', $types, true)
            && ($position->is(ActionPosition::Query) || ! in_array('array', $types, true));
    }

    /**
     * Refuses a path with a place no argument fills.
     *
     * @param  string  $path
     * @param  array<string, ActionFieldData>  $fields
     *
     * @throws ActionUnavailable
     */
    private static function assertPathIsFilled(string $path, array $fields): void
    {
        preg_match_all('/\{([^}]+)\}/', $path, $positions);

        $filled = array_filter(
            $fields,
            static fn (ActionFieldData $field): bool => $field->position->is(ActionPosition::Path),
        );

        if (array_diff($positions[1], array_keys($filled)) !== []) {
            throw ActionUnavailable::path();
        }
    }

    /**
     * The fields with those of the body; a name that is taken gets body_ before it.
     *
     * @param  array<string, ActionFieldData>  $fields
     * @param  list<ActionFieldData>  $body
     * @return array<string, ActionFieldData>
     */
    private static function withBody(array $fields, array $body): array
    {
        foreach ($body as $field) {
            $name = isset($fields[$field->name]) ? "body_{$field->name}" : $field->name;

            $fields[$name] = ActionFieldData::from([
                ...$field->all(),
                'name' => $name,
            ]);
        }

        return $fields;
    }

    /**
     * What the body of the request holds; none for a request without one.
     *
     * @param  SpecificationNode  $operation
     * @param  list<SpecificationNode>  $parameters
     * @return Option<ActionInput>
     *
     * @throws ActionUnavailable for a body that is neither JSON nor a form
     */
    private function bodyOf(SpecificationNode $operation, array $parameters): Option
    {
        if ($this->document->isSwagger()) {
            return $this->swaggerBodyOf($parameters);
        }

        $body = $this->document->open($operation->node('requestBody'));
        $isRequired = $body->holds('required', true);

        foreach ($body->node('content')->nodes() as $type => $content) {
            foreach (self::formatOf((string) $type) as $format) {
                return new Some($this->fieldsOfBody($content->node('schema'), $format, $isRequired));
            }
        }

        if ($isRequired) {
            throw ActionUnavailable::body();
        }

        return new None();
    }

    /**
     * What the body of a Swagger request holds: its one body, or the fields of its form.
     *
     * @param  list<SpecificationNode>  $parameters
     * @return Option<ActionInput>
     *
     * @throws ActionUnavailable for a form with a file
     */
    private function swaggerBodyOf(array $parameters): Option
    {
        foreach ($parameters as $parameter) {
            if ($parameter->holds('in', 'body')) {
                $isRequired = $parameter->holds('required', true);

                return new Some($this->fieldsOfBody($parameter->node('schema'), BodyFormat::Json, $isRequired));
            }
        }

        $form = self::formOf($parameters);

        return Option::when(
            ! $form->isEmpty(),
            fn (): ActionInput => $this->fieldsOfBody($form, BodyFormat::Form, true),
        );
    }

    /**
     * The fields of a Swagger form as one schema; empty when no parameter belongs to a form.
     *
     * @param  list<SpecificationNode>  $parameters
     * @return SpecificationNode
     *
     * @throws ActionUnavailable for a form with a file
     */
    private static function formOf(array $parameters): SpecificationNode
    {
        $properties = [];
        $required = [];

        foreach ($parameters as $parameter) {
            if (! $parameter->holds('in', 'formData')) {
                continue;
            }

            if ($parameter->holds('type', 'file')) {
                throw ActionUnavailable::body();
            }

            foreach ($parameter->string('name') as $name) {
                $properties[$name] = $parameter->values();

                $required[$name] = $parameter->holds('required', true);
            }
        }

        if ($properties === []) {
            return SpecificationNode::of([]);
        }

        return SpecificationNode::of([
            'properties' => $properties,
            'required' => array_keys(array_filter($required)),
        ]);
    }

    /**
     * How a body of the media type is written; none for one the journal cannot write.
     *
     * @param  string  $type
     * @return Option<BodyFormat>
     */
    private static function formatOf(string $type): Option
    {
        $plain = strtolower(trim(explode(';', $type)[0]));

        return match (true) {
            $plain === 'application/json', str_ends_with($plain, '+json') => new Some(BodyFormat::Json),
            $plain === self::FORM => new Some(BodyFormat::Form),
            default => new None(),
        };
    }

    /**
     * The fields of a body: one for each of its properties, or the whole body as one when it names none.
     *
     * @param  SpecificationNode  $node
     * @param  BodyFormat  $format
     * @param  bool  $isRequired
     * @return ActionInput
     */
    private function fieldsOfBody(SpecificationNode $node, BodyFormat $format, bool $isRequired): ActionInput
    {
        $schema = $this->schemas->read($node);
        $fields = ActionFieldData::ofProperties(SpecificationNode::of($schema), $isRequired);

        if ($fields === []) {
            $fields[] = ActionFieldData::named(self::BODY, ActionPosition::WholeBody, $isRequired, $schema);
        }

        return new ActionInput($fields, $format);
    }

    /**
     * The fields of the parameters that are sent beside the body, by their names.
     *
     * @param  list<SpecificationNode>  $parameters
     * @return array<string, ActionFieldData>
     */
    private function fieldsOf(array $parameters): array
    {
        $fields = [];

        foreach ($parameters as $parameter) {
            foreach ($this->fieldOf($parameter) as $field) {
                $fields[$field->name] = $field;
            }
        }

        return $fields;
    }
}
