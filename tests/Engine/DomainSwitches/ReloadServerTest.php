<?php

declare(strict_types=1);

namespace Tests\Engine\DomainSwitches;

use App\Engine\DomainSwitches\Jobs\ReloadServer;
use Illuminate\Support\Defer\DeferredCallbackCollection;
use Illuminate\Support\Facades\Process;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ReloadServer::class)]
final class ReloadServerTest extends EngineTestCase
{
    public function test_the_app_server_reloads_after_the_response_from_a_process_nothing_waits_for(): void
    {
        Process::fake();

        $this->app->call([new ReloadServer(), 'handle']);

        Process::assertNothingRan();

        $this->app->make(DeferredCallbackCollection::class)->invoke();

        Process::assertRan(
            '(php artisan octane:reload && php artisan journal:announce-domains) > /dev/null 2>&1 &',
        );
    }
}
