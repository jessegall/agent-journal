<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Routes;

use Domain\Automation\Http\Controllers\ShowTriggerPluralsController;
use Illuminate\Auth\AuthenticationException;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ShowTriggerPluralsController::class)]
final class ShowTriggerPluralsControllerTest extends EngineTestCase
{
    public function test_each_word_of_a_trigger_comes_with_the_forms_it_counts_in(): void
    {
        $this->actor();

        $response = $this->postJson('/automation-trigger-plurals', ['words' => ['voice memo']]);

        $response->assertSuccessful();

        $this->assertSame(
            [['word' => 'voice memo', 'forms' => ['voice memo', 'voice memos']]],
            $response->json('plurals'),
        );
    }

    public function test_only_who_is_signed_in_reads_the_forms(): void
    {
        $this->assertThrows(fn () => $this->postJson('/automation-trigger-plurals'), AuthenticationException::class);
    }
}
