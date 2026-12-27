<?php

declare(strict_types=1);

namespace Tests\Integrations;

use Domain\Integrations\Http\Controllers\StoreServiceSignInController;
use Domain\Integrations\Tests\Support\PlaysRemoteServer;
use Domain\Secrets\Tests\Support\SeedsSecrets;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(StoreServiceSignInController::class)]
final class ServiceKeysFromSecretsTest extends EngineTestCase
{
    use PlaysRemoteServer;
    use SeedsSecrets;

    public function test_a_saved_secret_is_the_key_and_only_what_stands_for_it_is_kept(): void
    {
        $this->fakeSecrets();

        $this->actor();

        $token = $this->savedSecret(self::WEATHER_KEY)->token();
        $draft = $this->weatherDraft($this->weatherSpecification())->withoutSignIn();
        $drafts = $this->drafts();

        $drafts->keep($draft);

        $this->post(route('integrations.services.sign-in', $draft->id), [
            'choice' => $draft->reading->signIns[0]->key,
            'keys' => ['key' => $token],
        ])->assertSessionHasNoErrors();

        $signIn = $drafts->get($draft->id)->signIn->get();

        $this->assertSame($token, $signIn->keyToken()->get());
        $this->assertStringNotContainsString(self::WEATHER_KEY, $signIn->toJson());
    }

    public function test_the_secret_of_someone_else_is_refused(): void
    {
        $this->fakeSecrets();
        $this->withExceptionHandling();
        $this->actor();

        $token = $this->savedSecret(self::WEATHER_KEY)->token();

        $this->actor();

        $draft = $this->weatherDraft($this->weatherSpecification())->withoutSignIn();

        $this->drafts()->keep($draft);

        $this->post(route('integrations.services.sign-in', $draft->id), [
            'choice' => $draft->reading->signIns[0]->key,
            'keys' => ['key' => $token],
        ])->assertSessionHasErrors('values');
    }
}
