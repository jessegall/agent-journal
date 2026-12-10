<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Data;

use App\Deprecated\Data\Validation\BuiltValueRuleResolver;
use Illuminate\Validation\ValidationException;
use Tests\Fixtures\Validation\LinePage;
use Tests\Fixtures\Validation\ShortLine;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\TestCase;

/**
 * A value built from values that were already built validates only its own fields; a nested value or list item given
 * as input is still validated in full.
 */
#[TestsMachinery(BuiltValueRuleResolver::class)]
final class BuiltValueRuleResolverTest extends TestCase
{
    public function test_built_nested_values_and_items_are_taken_as_they_are(): void
    {
        $line = new ShortLine('abc');

        $page = LinePage::validateAndCreate(['title' => $line, 'lines' => [$line, $line]]);

        $this->assertSame([$line, $line], $page->lines);
    }

    public function test_a_nested_item_given_as_input_is_validated(): void
    {
        $this->expectException(ValidationException::class);

        LinePage::validateAndCreate(['title' => new ShortLine('abc'), 'lines' => [['text' => 'too long']]]);
    }
}
