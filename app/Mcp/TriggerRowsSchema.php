<?php

declare(strict_types=1);

namespace App\Mcp;

use App\Engine\Triggers\Data\TriggerChoiceData;
use App\Engine\Triggers\Data\TriggerFormData;
use App\Engine\Triggers\Data\TriggerInputData;
use App\Engine\Triggers\Enums\TriggerInputType;
use App\Engine\Triggers\TriggerFormReader;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;

/**
 * The list of conditions a tool takes, one shape for each installed trigger.
 */
final readonly class TriggerRowsSchema
{
    /**
     * The most values a field names one by one.
     */
    private const int MOST_NAMED_VALUES_LIMIT = 12;

    public function __construct(private TriggerFormReader $forms) {}

    /**
     * The list of rows.
     */
    public function of(JsonSchema $schema): Type
    {
        $rows = array_map($this->rowOf($schema, ?), $this->forms->shapes());

        return $schema->array()->items($schema->anyOf($rows));
    }

    /**
     * The shape of the values of one trigger's condition, without its key.
     *
     * @param  JsonSchema  $schema
     * @param  TriggerFormData  $form
     * @return array<string, Type>
     */
    public function fieldsOf(JsonSchema $schema, TriggerFormData $form): array
    {
        $fields = [];

        foreach ($form->inputs as $input) {
            $fields[$input->name] = $this->fieldOf($schema, $input);
        }

        return $fields;
    }

    /**
     * The shape of a row of one trigger.
     */
    private function rowOf(JsonSchema $schema, TriggerFormData $form): Type
    {
        $fields = [
            'key' => $schema->string()->enum([$form->key])->required(),
            ...$this->fieldsOf($schema, $form),
        ];

        return $schema->object($fields)->description($form->label);
    }

    /**
     * The shape of one field.
     */
    private function fieldOf(JsonSchema $schema, TriggerInputData $input): Type
    {
        $value = $this->valueOf($schema, $input);
        $field = $input->isList ? $schema->array()->items($value) : $value;
        $described = $field->description($input->about);

        if ($input->isRequired) {
            return $described->required();
        }

        return $described;
    }

    /**
     * The shape of one value of a field, with the values of a short choice.
     */
    private function valueOf(JsonSchema $schema, TriggerInputData $input): Type
    {
        $values = array_merge(...array_map(
            static fn (TriggerChoiceData $choice): array => $choice->values,
            $input->choices,
        ));

        $isShort = count($values) <= self::MOST_NAMED_VALUES_LIMIT;

        if ($input->type->is(TriggerInputType::Choice) && $isShort && $values !== []) {
            return $schema->string()->enum($values);
        }

        return $schema->string();
    }
}
