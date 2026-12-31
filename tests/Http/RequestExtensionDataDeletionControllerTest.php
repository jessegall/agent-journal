<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Extensions\Commands\DeleteKeptData\DeleteKeptDataCommand;
use App\Engine\Extensions\Commands\KeepExtensionData\KeepExtensionDataCommand;
use App\Engine\Extensions\Data\ExtensionFacts;
use App\Engine\Extensions\Models\Extension;
use App\Engine\Extensions\Models\PendingExtensionChange;
use App\Http\Controllers\Settings\RequestExtensionDataDeletionController;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\File;
use Illuminate\Testing\TestResponse;
use Tests\Engine\Extensions\SeedsExtensions;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\ConfirmsPasswords;
use Tests\Support\EngineTestCase;
use Tests\Support\WritesUpdaterReports;

#[TestSubject(RequestExtensionDataDeletionController::class)]
final class RequestExtensionDataDeletionControllerTest extends EngineTestCase
{
    use ConfirmsPasswords;
    use SeedsExtensions;
    use WritesUpdaterReports;

    public function test_the_password_asks_the_updater_to_delete_the_kept_data(): void
    {
        $this->reportFolder();

        $this->actingOwner();

        $extension = $this->kept();

        $this->deleteData($extension, 'secret-words')->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame(
            "uninstall-delete {$extension->id} ".PendingExtensionChange::query()->sole()->id,
            trim(File::get(config('journal.updates.folder').'/requests/extension-request')),
        );
    }

    public function test_a_wrong_password_writes_nothing(): void
    {
        $this->reportFolder();

        $this->actingOwner();

        $extension = $this->kept();

        $this->withExceptionHandling();

        $this->deleteData($extension, 'wrong')->assertJsonValidationErrorFor('password');

        $this->assertFileDoesNotExist(config('journal.updates.folder').'/requests/extension-request');
    }

    public function test_a_post_to_the_actions_route_does_not_find_the_command(): void
    {
        $this->actingOwner();

        $extension = $this->kept();

        $this->withExceptionHandling();

        $command = class_basename(DeleteKeptDataCommand::class);

        $this->post(route('actions.run', [
            'command' => $command,
            'target' => $extension->id,
        ]))->assertNotFound();
    }

    private function kept(): Extension
    {
        $this->keptVersion('box-labels', ExtensionFacts::from());

        $extension = Extension::query()->sole();

        $this->dispatch(new KeepExtensionDataCommand($extension->id, CarbonImmutable::now()));

        return $extension->refresh();
    }

    private function deleteData(Extension $extension, string $password): TestResponse
    {
        $address = route('settings.extensions.delete-data', ['extension' => $extension->id]);

        $this->openBrowser();

        return $this->confirmPassword($this->post($address), $password);
    }
}
