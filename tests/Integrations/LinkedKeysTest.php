<?php

declare(strict_types=1);

namespace Tests\Integrations;

use App\Engine\Actors\Contracts\Actor;
use Domain\Integrations\Actions\ActionRequestBuilder;
use Domain\Integrations\Actions\ActionSender;
use Domain\Integrations\Commands\CreateDescribedService\CreateDescribedServiceCommand;
use Domain\Integrations\Data\ActionChoiceData;
use Domain\Integrations\Data\LinkedKeyData;
use Domain\Integrations\Data\SavedSignInData;
use Domain\Integrations\Exceptions\ActionRefused;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Support\LinkedKeyReader;
use Domain\Integrations\Tests\Support\SeedsServices;
use Domain\Secrets\Commands\DeleteSecret\DeleteSecretCommand;
use Domain\Secrets\Commands\ReplaceSecret\ReplaceSecretCommand;
use Domain\Secrets\Data\SecretValueData;
use Domain\Secrets\Models\Secret;
use Domain\Secrets\Tests\Support\SeedsSecrets;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(LinkedKeyReader::class)]
final class LinkedKeysTest extends EngineTestCase
{
    use SeedsSecrets;
    use SeedsServices;

    public function test_an_integration_signs_in_with_the_saved_secret_as_it_is_now(): void
    {
        Http::fake(['api.weather.example/*' => Http::response(['sky' => 'clear'])]);

        $this->fakeSecrets();

        $owner = $this->actor();
        $secret = $this->savedSecret(self::WEATHER_KEY);
        $account = $this->accountPointingAt($secret, $owner);

        $this->assertSame($secret->token(), $account->key_token->get());

        $this->sendForecast($account);
        $this->dispatch(new ReplaceSecretCommand($secret->id, SecretValueData::new('fake-newer-key-for-tests')));
        $this->sendForecast($account);

        $sent = Http::recorded()->map(static fn (array $pair): string => self::keyIn($pair[0]))->all();

        $this->assertSame([self::WEATHER_KEY, 'fake-newer-key-for-tests'], $sent);
    }

    public function test_an_integration_whose_secret_is_gone_sends_nothing(): void
    {
        Http::fake();

        $this->fakeSecrets();

        $owner = $this->actor();
        $secret = $this->savedSecret(self::WEATHER_KEY);
        $account = $this->accountPointingAt($secret, $owner);

        $this->dispatch(new DeleteSecretCommand($secret->id));

        $this->assertThrows(fn () => $this->sendForecast($account), ActionRefused::class);

        Http::assertNothingSent();
    }

    /**
     * The weather service of the owner, which signs in with the secret.
     */
    private function accountPointingAt(Secret $secret, Actor $owner): IntegrationAccount
    {
        $draft = $this->weatherDraft($this->weatherSpecification());

        $signIn = SavedSignInData::from([
            'values' => [],
            'linkedKeys' => [LinkedKeyData::from([
                'credential' => 'key',
                'token' => $secret->token(),
                'ownerId' => $owner->actorId(),
            ])],
        ]);

        $service = $draft->withSignIn($draft->reading->signIns[0]->key, $signIn)
            ->toService('Weather', ActionChoiceData::from(['isAll' => true]));

        $this->dispatch(new CreateDescribedServiceCommand($service));

        return IntegrationAccount::query()->findOrFail($service->accountId);
    }

    /**
     * Has the integration read the forecast of a city.
     */
    private function sendForecast(IntegrationAccount $account): void
    {
        $offer = array_find(
            $this->serviceOf($account)->offersWithApproval(),
            static fn ($offered): bool => $offered->action->key === 'forecast',
        );

        $request = $this->app->make(ActionRequestBuilder::class)->build($offer->action, ['city' => 'Utrecht']);

        $this->app->make(ActionSender::class)->send($offer, $this->permitOf($account), $request, static fn (): bool => true);
    }

    /**
     * The key the request was signed with.
     */
    private static function keyIn(Request $request): string
    {
        return str_replace('Bearer ', '', $request->header('Authorization')[0] ?? '');
    }
}
