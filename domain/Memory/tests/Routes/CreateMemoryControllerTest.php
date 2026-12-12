<?php

declare(strict_types=1);

namespace Domain\Memory\Tests\Routes;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Memory\Http\Controllers\CreateMemoryController;

#[Tests(CreateMemoryController::class)]
final class CreateMemoryControllerTest extends EngineTestCase
{
    public function test_a_post_creates_the_memory_and_goes_back(): void
    {
        $this->actor();

        $this->from(route('memories.index'))->post(route('memories.store'), ['text' => 'Keep pages small.'])->assertRedirect(route('memories.index'));

        $this->assertDatabaseHas('memories', ['text' => 'Keep pages small.']);
    }

    public function test_a_post_without_its_fields_comes_back_with_errors(): void
    {
        $this->actor();
        $this->withExceptionHandling();

        $this->from(route('memories.index'))->post(route('memories.store'), [])->assertSessionHasErrors('text');

        $this->assertDatabaseCount('memories', 0);
    }
}
