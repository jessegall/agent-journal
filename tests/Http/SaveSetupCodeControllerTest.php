<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Http\Controllers\Setup\SaveSetupCodeController;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SaveSetupCodeController::class)]
final class SaveSetupCodeControllerTest extends EngineTestCase
{
    #[TestWith([' AB12cd34 '])]
    #[TestWith(['https://journal.example.com/setup/open/ab12cd34'])]
    public function test_the_code_or_the_address_that_holds_it_opens_the_setup(string $typed): void
    {
        config(['journal.setup_code' => 'ab12cd34']);

        $this->post('/setup/code', ['code' => $typed])
            ->assertRedirect('/setup')
            ->assertCookie(config('session.cookie').'-setup_code', 'ab12cd34');
    }

    public function test_a_wrong_code_is_refused_and_a_few_too_many_have_to_wait(): void
    {
        $this->withExceptionHandling();
        config(['journal.setup_code' => 'ab12cd34']);

        $wrong = __('core.requests.setup.save_code.wrong');
        $this->post('/setup/code', ['code' => 'ab12cd35'])->assertSessionHasErrors(['code' => $wrong]);

        foreach (range(1, 10) as $_) {
            $this->post('/setup/code', ['code' => 'ab12cd35']);
        }

        $this->post('/setup/code', ['code' => 'ab12cd34'])
            ->assertSessionHasErrors(['code' => __('core.pages.login.throttled_note')]);
    }
}
