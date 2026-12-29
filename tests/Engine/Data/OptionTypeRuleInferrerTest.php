<?php

declare(strict_types=1);

namespace Tests\Engine\Data;

use App\Engine\Data\Validation\OptionTypeRuleInferrer;
use Domain\Books\Data\CreateBookPageData;
use Domain\Books\Enums\BookPageStatus;
use Domain\Comments\Data\CreateCommentData;
use Illuminate\Validation\ValidationException;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(OptionTypeRuleInferrer::class)]
final class OptionTypeRuleInferrerTest extends EngineTestCase
{
    public function test_a_field_that_may_be_left_out_takes_only_the_type_it_names(): void
    {
        $this->assertRefused(CreateBookPageData::class, ['title' => 'Start', 'body' => ['a list']], 'body');
        $this->assertRefused(CreateBookPageData::class, ['title' => 'Start', 'status' => 'made up'], 'status');
        $this->assertRefused(CreateBookPageData::class, ['title' => 'Start', 'status' => ['written']], 'status');
        $this->assertRefused(CreateCommentData::class, [
            'text' => 'Fine',
            'record' => 'document:01JZZZZZZZZZZZZZZZZZZZZZZZ',
            'quoteStart' => 'made up',
        ], 'quoteStart');
    }

    public function test_a_value_that_fits_and_one_that_is_left_out_pass(): void
    {
        $page = CreateBookPageData::validateAndCreate(['title' => 'Start', 'status' => BookPageStatus::Written->value]);

        $this->assertSame(BookPageStatus::Written, $page->status->get());
        $this->assertTrue($page->body->isEmpty());
    }

    /**
     * Asserts the values are refused for the field alone.
     *
     * @param  class-string  $class
     * @param  array<string, mixed>  $values
     * @param  string  $field
     */
    private function assertRefused(string $class, array $values, string $field): void
    {
        try {
            $class::validateAndCreate($values);

            $this->fail("A wrong {$field} went through.");
        } catch (ValidationException $refused) {
            $this->assertSame([$field], $refused->validator->errors()->keys());
        }
    }
}
