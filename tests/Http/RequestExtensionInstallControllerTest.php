<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Extensions\Commands\InstallExtension\InstallExtensionCommand;
use App\Engine\Extensions\Models\ExtensionVersion;
use App\Engine\Extensions\Resources\ExtensionVersionResource;
use App\Http\Controllers\Settings\RequestExtensionInstallController;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\Engine\Extensions\SeedsExtensions;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\WritesUpdaterReports;

#[TestSubject(RequestExtensionInstallController::class)]
final class RequestExtensionInstallControllerTest extends EngineTestCase
{
    use SeedsExtensions;
    use WritesUpdaterReports;

    public function test_the_password_writes_the_yes_and_asks_the_updater(): void
    {
        $this->reportFolder();

        $owner = $this->actingOwner();
        $version = $this->keptVersion('box-labels');

        $this->install($version, 'secret-words')->assertRedirect()->assertSessionHasNoErrors();

        $kept = ExtensionVersion::query()->findOrFail($version->id);

        $this->assertSame($owner->actorId(), $kept->approved_by_actor_id);

        $this->assertSame(
            'install '.Str::lower($version->id),
            trim(File::get(config('journal.updates.folder').'/requests/extension-request')),
        );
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

        $this->install($version, 'wrong')->assertSessionHasErrors('password');

        $this->assertNull(ExtensionVersion::query()->findOrFail($version->id)->approved_at);
        $this->assertFileDoesNotExist(config('journal.updates.folder').'/requests/extension-request');
    }

    public function test_the_sixth_guess_in_a_minute_is_refused(): void
    {
        $this->actingOwner();

        $version = $this->keptVersion('box-labels');

        $this->withExceptionHandling();

        foreach (range(1, 5) as $guess) {
            $this->install($version, 'wrong');
        }

        $this->install($version, 'secret-words')->assertSessionHasErrors('password');

        $this->assertNull(ExtensionVersion::query()->findOrFail($version->id)->approved_at);
    }

    public function test_one_that_is_not_an_owner_finds_nothing(): void
    {
        $version = $this->keptVersion('box-labels');

        $this->actor();

        $this->withExceptionHandling();

        $this->install($version, 'secret-words')->assertNotFound();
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

    /**
     * Posts the password for the version.
     */
    private function install(ExtensionVersionResource $version, string $password): TestResponse
    {
        $address = route('settings.extensions.install', ['version' => $version->id]);

        return $this->post($address, ['password' => $password]);
    }
}
