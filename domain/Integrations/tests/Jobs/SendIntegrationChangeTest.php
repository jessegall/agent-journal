<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Jobs;

use App\Engine\Secrets\Contracts\SecretStorage;
use Domain\Integrations\Commands\AllowIntegrationChange\AllowIntegrationChangeCommand;
use Domain\Integrations\Jobs\SendIntegrationChange;
use Domain\Integrations\Support\SignInSeal;
use Domain\Integrations\Tests\Support\SecretsReadWith;
use Domain\Integrations\Tests\Support\SeedsChanges;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SendIntegrationChange::class)]
final class SendIntegrationChangeTest extends EngineTestCase
{
    use SeedsChanges;

    public function test_an_allowed_change_is_not_sent_once_its_service_is_closed_to_the_agent(): void
    {
        Http::fake();

        $change = $this->preparedChange();

        Queue::fake([SendIntegrationChange::class]);

        $this->dispatch(new AllowIntegrationChangeCommand($change->id));

        $this->app->instance(SecretStorage::class, new SecretsReadWith(
            $this->app->make(SecretStorage::class),
            fn () => $this->closeServicesElsewhere($change->actor_id),
        ));
        $this->app->forgetInstance(SignInSeal::class);
        $this->app->call([new SendIntegrationChange($change->id), 'handle']);

        Http::assertNothingSent();
    }
}
