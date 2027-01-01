<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Drivers\Contracts\LockedFileSource;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Drivers\Accounts\Enums\AccountLoginStatus;
use App\Engine\Drivers\Accounts\Enums\AccountLoginWait;
use App\Engine\Drivers\Accounts\Jobs\RunAccountLogin;
use App\Engine\Drivers\Accounts\Models\AccountLogin;
use App\Http\Controllers\Accounts\StartAccountLoginController;
use App\Engine\Sessions\Jobs\PrepareProviderImage;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;
use Tests\Drivers\SeenDocker;
use Tests\Drivers\SeenFileSource;

#[TestSubject(StartAccountLoginController::class)]
final class StartAccountLoginControllerTest extends EngineTestCase
{
    use CountsDatabaseQueries;

    public function test_starting_a_login_reads_driver_images_at_most_twice(): void
    {
        Queue::fake([RunAccountLogin::class, PrepareProviderImage::class]);
        $this->app->instance(DockerService::class, new SeenDocker());
        $this->app->instance(LockedFileSource::class, new SeenFileSource());
        $this->actor();

        $this->from('/agents')->post('/accounts/logins', ['provider' => 'codex'])->assertRedirect();
        $job = Queue::pushed(RunAccountLogin::class)->sole();

        $queries = $this->queriesOn('driver_images', function () use ($job): void {
            $this->app->call([$job, 'handle']);
        });

        $this->assertCount(1, $queries);
        $this->assertSame(AccountLoginWait::Image, AccountLogin::query()->sole()->waits_for->get());
    }

    public function test_the_viewer_starts_a_provider_login_and_goes_back_to_an_address_that_names_it(): void
    {
        Queue::fake();

        $this->actor();

        $response = $this->from('/agents?search=ada')->post('/accounts/logins', ['provider' => 'codex']);

        $login = AccountLogin::query()->sole();

        $response->assertRedirect("/agents?search=ada&login={$login->id}");
        $this->assertSame(AccountLoginStatus::Starting, $login->status);
        Queue::assertPushed(RunAccountLogin::class);
    }
}
