<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Http\Controllers\Setup\SaveSetupNameController;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SaveSetupNameController::class)]
final class SaveSetupNameControllerTest extends EngineTestCase
{
    public function test_the_name_is_kept_for_the_next_step(): void
    {
        $this->post('/setup/name', [
            'first_name' => 'Ada',
            'last_name' => 'Lovelace',
        ])->assertRedirect('/setup/email');

        $this->get('/setup/name')->assertInertia(fn (AssertableInertia $page) => $page->where('firstName', 'Ada')->where('lastName', 'Lovelace'));
    }

    public function test_a_missing_first_name_is_refused(): void
    {
        $this->withExceptionHandling();

        $this->post('/setup/name', ['first_name' => ''])->assertSessionHasErrors('first_name');
    }
}
