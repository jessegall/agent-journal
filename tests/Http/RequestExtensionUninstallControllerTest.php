<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Extensions\Commands\UninstallExtension\UninstallExtensionCommand;
use App\Engine\Extensions\Models\Extension;
use App\Engine\Extensions\Models\PendingExtensionChange;
use App\Http\Controllers\Settings\RequestExtensionUninstallController;
use App\Http\Support\ExtensionFrames;
use Illuminate\Support\Facades\File;
use Illuminate\Testing\TestResponse;
use Tests\Engine\Extensions\SeedsExtensions;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\ConfirmsPasswords;
use Tests\Support\EngineTestCase;
use Tests\Support\WritesUpdaterReports;

#[TestSubject(RequestExtensionUninstallController::class)]
final class RequestExtensionUninstallControllerTest extends EngineTestCase
{
    use ConfirmsPasswords;
    use SeedsExtensions;
    use WritesUpdaterReports;

    public function test_the_password_asks_the_updater_to_delete_the_data(): void
    {
        $this->reportFolder();

        $this->actingOwner();

        $extension = $this->installed();

        $this->uninstall($extension, 'secret-words')->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame(
            "uninstall-delete {$extension->id} ".PendingExtensionChange::query()->sole()->id,
            trim(File::get(config('journal.updates.folder').'/requests/extension-request')),
        );
    }

    public function test_a_wrong_password_writes_nothing(): void
    {
        $this->reportFolder();

        $this->actingOwner();

        $extension = $this->installed();

        $this->withExceptionHandling();

        $this->uninstall($extension, 'wrong')->assertJsonValidationErrorFor('password');

        $this->assertFileDoesNotExist(config('journal.updates.folder').'/requests/extension-request');
    }

    public function test_one_that_is_not_an_owner_finds_nothing(): void
    {
        $extension = $this->installed();

        $this->actor();
        $this->withExceptionHandling();

        $address = route('settings.extensions.uninstall', ['extension' => $extension->id]);

        $this->post($address, ['dataChoice' => 'delete'])->assertNotFound();
    }

    public function test_a_post_to_the_actions_route_does_not_find_the_command(): void
    {
        $this->actingOwner();

        $extension = $this->installed();

        $this->withExceptionHandling();

        $command = class_basename(UninstallExtensionCommand::class);

        $this->post(route('actions.run', [
            'command' => $command,
            'target' => $extension->id,
        ]))->assertNotFound();
    }

    private function installed(): Extension
    {
        $this->installsList(['box-labels' => $this->keptVersion('box-labels')]);

        return Extension::query()->sole();
    }

    private function uninstall(Extension $extension, string $password): TestResponse
    {
        $address = route('settings.extensions.uninstall', ['extension' => $extension->id]);

        $this->openBrowser();

        $question = $this->post($address, [
            'dataChoice' => 'delete',
            'backup' => '0',
        ]);

        $question->assertJsonPath('action', __('core.requests.extension.uninstall_with_data', [
            'name' => ExtensionFrames::nameOf($extension),
        ]));

        return $this->confirmPassword($question, $password);
    }
}
