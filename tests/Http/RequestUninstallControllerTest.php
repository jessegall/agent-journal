<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Http\Controllers\Settings\RequestUninstallController;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\ConfirmsPasswords;
use Tests\Support\EngineTestCase;

#[TestSubject(RequestUninstallController::class)]
final class RequestUninstallControllerTest extends EngineTestCase
{
    use ConfirmsPasswords;

    public function test_uninstall_is_refused_for_a_wrong_name_and_asked_of_the_updater_for_the_journals_own(): void
    {
        $folder = sys_get_temp_dir().'/journal-updates-'.bin2hex(random_bytes(4));

        config(['journal.updates.folder' => $folder]);

        $this->actingOwner();

        $this->openBrowser();

        $this->post(route('settings.uninstall'), ['name' => 'Another'])->assertSessionHasErrors('name');

        $question = $this->post(route('settings.uninstall'), [
            'name' => config('app.name'),
            'docker' => '1',
        ]);

        $this->confirmPassword($question, 'wrong')->assertJsonValidationErrorFor('password');

        $this->assertFileDoesNotExist("{$folder}/requests/uninstall");

        $this->confirmPassword($question)->assertRedirect();

        $this->assertSame("no\n", file_get_contents("{$folder}/requests/uninstall"));

        $this->get('/settings')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('danger.actions.2.line', __('core.pages.settings.danger.uninstall.uninstalling'))
            ->etc());
    }
}
