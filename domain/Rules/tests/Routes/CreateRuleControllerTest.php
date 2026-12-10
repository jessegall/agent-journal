<?php

declare(strict_types=1);

namespace Domain\Rules\Tests\Routes;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Rules\Http\Controllers\CreateRuleController;
use Domain\Rules\Models\Rule;

#[Tests(CreateRuleController::class)]
final class CreateRuleControllerTest extends EngineTestCase
{
    public function test_a_post_creates_the_rule_and_goes_back(): void
    {
        $this->actor();

        $response = $this->from('/rules')->post('/rules', ['text' => 'x']);

        $created = Rule::query()->firstOrFail()->asResource();
        $response->assertRedirect('/rules')->assertInertiaFlash('notice', $created->createdNotice());

        $this->assertDatabaseHas('rules', ['text' => 'x']);
    }

    public function test_a_bad_post_comes_back_with_errors(): void
    {
        $this->actor();
        $this->withExceptionHandling();

        $this->from('/rules')->post('/rules', [])->assertRedirect('/rules')->assertSessionHasErrors('text');

        $this->assertDatabaseCount('rules', 0);
    }
}
