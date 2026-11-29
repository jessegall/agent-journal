<?php

declare(strict_types=1);

namespace App\Connections\Integrations;

use App\Connections\Exceptions\IntegrationRefused;
use App\Connections\Integrations\Declarations\ActionDeclaration;

/**
 * The inputs of one operation, checked against what the action declares: each by its type, every required one there,
 * and nothing undeclared. A value only ever fills its own slot of the request; it is never written into a query.
 */
final readonly class OperationInput
{
    /**
     * @param  array<string, string|int|bool>  $values
     */
    private function __construct(public array $values) {}

    /**
     * @param  array<string, mixed>  $given
     */
    public static function check(ActionDeclaration $action, array $given): self
    {
        $declared = [];

        foreach ($action->inputs as $declaredInput) {
            $declared[$declaredInput->name] = $declaredInput;
        }

        $unknown = array_diff(array_keys($given), array_keys($declared));

        if ($unknown !== []) {
            throw IntegrationRefused::field($action->key, '/inputs', 'it declares no input '.implode(', ', $unknown));
        }

        $values = [];

        foreach ($declared as $name => $input) {
            if (! array_key_exists($name, $given)) {
                if ($input->isRequired) {
                    throw IntegrationRefused::field($action->key, "/inputs/{$name}", 'the input is required');
                }

                continue;
            }

            if (! $input->type->accepts($given[$name])) {
                throw IntegrationRefused::field($action->key, "/inputs/{$name}", "it is not a {$input->type->value}");
            }

            $values[$name] = $given[$name];
        }

        return new self($values);
    }

    /**
     * The declared request body with every input slot filled by its checked value.
     *
     * @param  array<array-key, mixed>  $body
     * @return array<array-key, mixed>
     */
    public function fill(array $body): array
    {
        $filled = [];

        foreach ($body as $key => $part) {
            $filled[$key] = $this->filledPart($part);
        }

        return $filled;
    }

    /**
     * A slot that names an input becomes that input's value; any other part is filled through.
     */
    private function filledPart(mixed $part): mixed
    {
        if (! is_array($part)) {
            return $part;
        }

        if (array_keys($part) === ['input'] && is_string($part['input'])) {
            return $this->values[$part['input']] ?? null;
        }

        return $this->fill($part);
    }
}
