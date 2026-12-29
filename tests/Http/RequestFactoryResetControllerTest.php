<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Http\Controllers\Settings\RequestFactoryResetController;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RequestFactoryResetController::class)]
final class RequestFactoryResetControllerTest extends EngineTestCase
{
    public function test_a_factory_reset_asks_for_the_password_and_has_no_other_address(): void
    {
        $folder = sys_get_temp_dir().'/journal-updates-'.bin2hex(random_bytes(4));

        config([
            'journal.updates.folder' => $folder,
            'journal.setup_code' => 'the-code',
        ]);

        $this->actingOwner();
        $this->withExceptionHandling();

        $this->post('/actions/RequestFactoryResetCommand')->assertNotFound();
        $this->post('/actions/RequestUninstallCommand', ['removesDocker' => '1'])->assertNotFound();
        $this->post(route('settings.factory-reset'), ['password' => 'wrong'])->assertSessionHasErrors('password');
        $this->post(route('settings.factory-reset'), ['password' => ['wrong']])->assertSessionHasErrors('password');

        $this->assertSame([], glob("{$folder}/*") ?: []);

        $this->post(route('settings.factory-reset'), ['password' => 'secret-words'])
            ->assertRedirect()
            ->assertCookie(config('session.cookie').'-setup_code', 'the-code');

        $this->assertNotSame([], glob("{$folder}/*") ?: []);
    }
}
