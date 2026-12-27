<?php

declare(strict_types=1);

namespace Tests\Engine\Data;

use App\Engine\Data\Validation\EnumRuleReplacer;
use App\Engine\States\Data\ToolConditionData;
use App\Engine\States\Enums\ToolOrigin;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\ValidationException;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(EnumRuleReplacer::class)]
final class EnumRuleReplacerTest extends EngineTestCase
{
    public function test_a_value_of_the_enum_passes_and_another_is_refused_with_the_usual_message(): void
    {
        $condition = ToolConditionData::validateAndCreate(['origin' => ToolOrigin::Journal->value]);

        $this->assertSame(ToolOrigin::Journal, $condition->origin);

        try {
            ToolConditionData::validateAndCreate(['origin' => 'nowhere']);

            $this->fail('A value outside the enum went through.');
        } catch (ValidationException $refused) {
            $this->assertSame(__('validation.enum', ['attribute' => 'origin']), $refused->validator->errors()->first('origin'));
        }
    }

    public function test_the_rule_reads_as_the_name_of_the_enum_and_not_as_all_its_values(): void
    {
        $rules = ToolConditionData::getValidationRules(['origin' => ToolOrigin::Journal->value]);

        [$rule] = array_values(array_filter($rules['origin'], static fn (mixed $rule): bool => $rule instanceof Enum));

        $this->assertSame('enum:'.ToolOrigin::class, (string) $rule);
    }
}
