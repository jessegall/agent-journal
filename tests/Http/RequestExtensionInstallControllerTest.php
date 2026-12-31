<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Extensions\Commands\InstallExtension\InstallExtensionCommand;
use App\Engine\Extensions\Commands\StopExtensionInstall\StopExtensionInstallCommand;
use App\Engine\Extensions\Jobs\ResumeExtensionChange;
use App\Engine\Extensions\Models\Extension;
use App\Engine\Extensions\Models\ExtensionVersion;
use App\Engine\Extensions\Models\PendingExtensionChange;
use App\Engine\Extensions\Resources\ExtensionVersionResource;
use App\Http\Controllers\Settings\RequestExtensionInstallController;
use App\Http\Support\ExtensionFrames;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\Engine\Extensions\SeedsExtensions;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\ConfirmsPasswords;
use Tests\Support\EngineTestCase;
use Tests\Support\WritesUpdaterReports;

#[TestSubject(RequestExtensionInstallController::class)]
final class RequestExtensionInstallControllerTest extends EngineTestCase
{
    use ConfirmsPasswords;
    use SeedsExtensions;
    use WritesUpdaterReports;

    public function test_the_password_writes_the_yes_and_asks_the_updater(): void
    {
        $this->reportFolder();

        $owner = $this->actingOwner();
        $version = $this->keptVersion('box-labels');

        $name = ExtensionFrames::nameOf(Extension::query()->sole());
        $action = __('core.pages.settings.extensions.install_title', ['name' => $name]);

        $this->openBrowser();
        $this->post(route('settings.extensions.install', ['version' => $version->id]))->assertJsonPath('action', $action);

        $this->install($version, 'secret-words')->assertRedirect()->assertSessionHasNoErrors();

        $kept = ExtensionVersion::query()->findOrFail($version->id);

        $this->assertSame($owner->actorId(), $kept->approved_by_actor_id);

        $this->assertSame(
            'install '.Str::lower($version->id).' '.PendingExtensionChange::query()->sole()->id,
            trim(File::get(config('journal.updates.folder').'/requests/extension-request')),
        );
    }

    public function test_a_second_change_is_refused_while_the_first_waits_for_the_updater(): void
    {
        $this->reportFolder();
        $this->actingOwner();

        $first = $this->keptVersion('box-labels');
        $second = $this->keptVersion('tags');

        $this->install($first, 'secret-words')->assertSessionHasNoErrors();

        $this->withExceptionHandling();

        $this->install($second, 'secret-words')->assertSessionHasErrors('form');

        $this->assertNull(ExtensionVersion::query()->findOrFail($second->id)->approved_at);
        $this->assertStringContainsString(Str::lower($first->id), File::get($this->requestFile()));
    }

    public function test_a_request_the_updater_has_none_of_is_written_again(): void
    {
        $this->reportFolder();
        $this->actingOwner();
        $version = $this->keptVersion('box-labels');

        $this->install($version, 'secret-words')->assertSessionHasNoErrors();
        $written = File::get($this->requestFile());
        File::delete($this->requestFile());

        app()->call([new ResumeExtensionChange(), 'handle']);

        $this->assertSame($written, File::get($this->requestFile()));
    }

    public function test_a_stopped_change_makes_room_for_the_next_and_is_not_written_again(): void
    {
        $this->reportFolder();
        $this->actingOwner();

        $first = $this->keptVersion('box-labels');
        $second = $this->keptVersion('tags');

        $this->install($first, 'secret-words')->assertSessionHasNoErrors();
        $this->dispatch(new StopExtensionInstallCommand(PendingExtensionChange::query()->sole()->id));
        File::delete($this->requestFile());

        app()->call([new ResumeExtensionChange(), 'handle']);

        $this->assertFileDoesNotExist($this->requestFile());
        $this->install($second, 'secret-words')->assertSessionHasNoErrors();
        $this->assertStringContainsString(Str::lower($second->id), File::get($this->requestFile()));
    }

    public function test_a_journal_in_a_cluster_keeps_no_yes_and_writes_nothing(): void
    {
        $this->reportFolder();

        $this->actingOwner();

        $version = $this->keptVersion('box-labels');

        config(['journal.updates.host_updater' => false]);

        $this->withExceptionHandling();

        $this->install($version, 'secret-words')->assertSessionHasErrors('form');

        $this->assertNull(ExtensionVersion::query()->findOrFail($version->id)->approved_at);
        $this->assertFileDoesNotExist(config('journal.updates.folder').'/requests/extension-request');
    }

    public function test_a_wrong_password_writes_nothing(): void
    {
        $this->reportFolder();

        $this->actingOwner();

        $version = $this->keptVersion('box-labels');

        $this->withExceptionHandling();

        $this->install($version, 'wrong')->assertJsonValidationErrorFor('password');

        $this->assertNull(ExtensionVersion::query()->findOrFail($version->id)->approved_at);
        $this->assertFileDoesNotExist(config('journal.updates.folder').'/requests/extension-request');
    }

    public function test_one_that_is_not_an_owner_finds_nothing(): void
    {
        $version = $this->keptVersion('box-labels');

        $this->actor();

        $this->withExceptionHandling();

        $this->post(route('settings.extensions.install', ['version' => $version->id]))->assertNotFound();
    }

    public function test_a_post_to_the_actions_route_does_not_find_the_command(): void
    {
        $this->actingOwner();

        $version = $this->keptVersion('box-labels');

        $this->withExceptionHandling();

        $command = class_basename(InstallExtensionCommand::class);

        $this->post(route('actions.run', [
            'command' => $command,
            'target' => $version->id,
        ]))->assertNotFound();

        $this->assertNull(ExtensionVersion::query()->findOrFail($version->id)->approved_at);
    }

    private function requestFile(): string
    {
        return config('journal.updates.folder').'/requests/extension-request';
    }

    /**
     * Installs the version, with the password when it is asked for.
     */
    private function install(ExtensionVersionResource $version, string $password): TestResponse
    {
        $address = route('settings.extensions.install', ['version' => $version->id]);

        $this->openBrowser();

        return $this->confirmPassword($this->post($address), $password);
    }
}
