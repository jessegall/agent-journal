<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Data\Validation\Rules;

use App\Deprecated\Data\Validation\Rules\AtLeastSumOfRule;
use App\Deprecated\Data\Validation\Rules\DistinctListRule;
use App\Deprecated\Data\Validation\Rules\MaxBytesRule;
use App\Deprecated\Data\Validation\Rules\SelectedFromRule;
use App\Deprecated\Data\Validation\Rules\StrictlyOrderedRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Tests\Fixtures\Validation\RankedItem;
use Tests\Deprecated\TestCase;

/**
 * The rules a value class checks its lists with: items once each, a choice among a sibling list, a number at least a
 * sibling sum, a text within a byte limit, and items in order.
 */
final class ValueRulesOfListsTest extends TestCase
{
    public function test_a_distinct_list_fails_an_item_named_twice_whole_or_by_its_field(): void
    {
        $this->assertTrue(self::passes(new DistinctListRule(), ['one', 'two']));
        $this->assertFalse(self::passes(new DistinctListRule(), ['one', 'one']));
        $this->assertTrue(self::passes(new DistinctListRule('key'), [['key' => 'a'], ['key' => 'b']]));
        $this->assertFalse(self::passes(new DistinctListRule('key'), [['key' => 'a', 'n' => 1], ['key' => 'a', 'n' => 2]]));
    }

    public function test_a_choice_is_one_of_the_list(): void
    {
        $projects = ['projects' => [['id' => 'a'], ['id' => 'b']]];

        $this->assertTrue(self::passes(self::selectedFrom($projects), 'b'));
        $this->assertFalse(self::passes(self::selectedFrom($projects), 'c'));
        $this->assertFalse(self::passes(self::selectedFrom(['projects' => []]), 'a'));
    }

    public function test_a_number_below_the_sum_of_the_list_fails(): void
    {
        $rule = new AtLeastSumOfRule('steps', 'seconds');
        $rule->setData(['steps' => [['seconds' => 20], ['seconds' => 15]]]);

        $this->assertTrue(self::passes($rule, 35));
        $this->assertFalse(self::passes($rule, 34));
    }

    public function test_a_text_is_measured_in_bytes(): void
    {
        $rule = new MaxBytesRule(3);

        $this->assertTrue(self::passes($rule, 'abc'));
        $this->assertFalse(self::passes($rule, 'éé'));
    }

    public function test_a_list_out_of_order_or_with_a_repeat_fails(): void
    {
        $rule = new StrictlyOrderedRule();

        $this->assertTrue(self::passes($rule, [new RankedItem(1), new RankedItem(2)]));
        $this->assertFalse(self::passes($rule, [new RankedItem(2), new RankedItem(1)]));
        $this->assertFalse(self::passes($rule, [new RankedItem(1), new RankedItem(1)]));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function selectedFrom(array $data): SelectedFromRule
    {
        $rule = new SelectedFromRule('projects', 'id');
        $rule->setData($data);

        return $rule;
    }

    private static function passes(ValidationRule $rule, mixed $value): bool
    {
        $passed = true;
        $rule->validate('items', $value, function () use (&$passed): void {
            $passed = false;
        });

        return $passed;
    }
}
