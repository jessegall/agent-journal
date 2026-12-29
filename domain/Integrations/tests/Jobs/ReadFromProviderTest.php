<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Jobs;

use Domain\Integrations\Enums\ProviderRead;
use Domain\Integrations\Exceptions\ProviderReadFailed;
use Domain\Integrations\Jobs\ReadFromProvider;
use Domain\Integrations\Support\AccountRepositoryReader;
use Domain\Integrations\Support\ProviderReadStore;
use Domain\Integrations\Support\UserAccess;
use Domain\Integrations\Tests\Support\SeedsChatAccounts;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ReadFromProvider::class)]
final class ReadFromProviderTest extends EngineTestCase
{
    use SeedsChatAccounts;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAda();
    }

    public function test_one_worker_is_asked_while_the_list_is_read_and_the_screen_waits_for_none(): void
    {
        Queue::fake([ReadFromProvider::class]);

        $sent = Http::recorded()->count();
        $reader = $this->app->make(AccountRepositoryReader::class);
        $permit = $this->app->make(UserAccess::class)->permitFor($this->ada, $this->account);

        $this->assertTrue($reader->repositoriesOf($permit)->isEmpty());
        $this->assertTrue($reader->repositoriesOf($permit)->isEmpty());
        $this->assertCount($sent, Http::recorded());

        Queue::assertPushed(ReadFromProvider::class, 1);
    }

    public function test_the_worker_keeps_what_the_service_lists_for_the_next_screen(): void
    {
        $permit = $this->app->make(UserAccess::class)->permitFor($this->ada, $this->account);

        Queue::fake([ReadFromProvider::class]);

        $reader = $this->app->make(AccountRepositoryReader::class);

        $reader->repositoriesOf($permit);

        $job = new ReadFromProvider($this->account->id, $this->ada->actorId(), ProviderRead::Listing, '');

        $this->app->call([$job, 'handle']);

        $this->assertTrue($reader->repositoriesOf($permit)->isDefined());
    }

    public function test_a_failed_read_is_told_to_one_screen_and_then_read_again(): void
    {
        $permit = $this->app->make(UserAccess::class)->permitFor($this->ada, $this->account);

        $reads = $this->app->make(ProviderReadStore::class);

        $reads->fail(ProviderRead::Listing, $permit, '', 'No answer');

        Queue::fake([ReadFromProvider::class]);

        $reader = $this->app->make(AccountRepositoryReader::class);

        $this->assertThrows(fn () => $reader->repositoriesOf($permit), ProviderReadFailed::class);

        $this->app->forgetInstance(ProviderReadStore::class);
        $this->app->forgetInstance(AccountRepositoryReader::class);

        $this->assertTrue($this->app->make(AccountRepositoryReader::class)->repositoriesOf($permit)->isEmpty());

        Queue::assertPushed(ReadFromProvider::class, 1);
    }
}
