<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Http;

use Domain\Integrations\Data\ServiceDraftData;
use Domain\Integrations\Http\Controllers\StoreServiceSignInController;
use Domain\Integrations\Support\ServiceReader;
use Domain\Integrations\Tests\Support\PlaysRemoteServer;
use Domain\Secrets\Tests\Support\SeedsSecrets;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(StoreServiceSignInController::class)]
final class StoreServiceSignInControllerTest extends EngineTestCase
{
    use PlaysRemoteServer;
    use SeedsSecrets;

    public function test_the_typed_values_are_kept_with_the_draft_and_sent_nowhere_else(): void
    {
        $this->actor();

        $draft = $this->weatherDraft($this->weatherSpecification())->withoutSignIn();
        $drafts = $this->drafts();

        $drafts->keep($draft);

        $response = $this->post(route('integrations.services.sign-in', $draft->id), [
            'choice' => $draft->reading->signIns[0]->key,
            'values' => ['key' => self::WEATHER_KEY],
        ]);

        $response->assertSessionHasNoErrors();

        $this->assertStringNotContainsString(self::WEATHER_KEY, json_encode(session()->all(), JSON_THROW_ON_ERROR));
        $this->assertSame(['key' => self::WEATHER_KEY], $drafts->get($draft->id)->signIn->get()->values);
    }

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

    public function test_a_missing_value_is_refused(): void
    {
        $this->withExceptionHandling();

        $this->actor();

        $draft = $this->weatherDraft($this->weatherSpecification())->withoutSignIn();

        $this->drafts()->keep($draft);

        $this->post(route('integrations.services.sign-in', $draft->id), [
            'choice' => $draft->reading->signIns[0]->key,
            'values' => [],
        ])->assertSessionHasErrors();
    }

    public function test_a_pasted_token_reads_the_tools_of_a_server(): void
    {
        $this->actor();

        $this->playServer(wantsSignIn: true);

        $reading = $this->app->make(ServiceReader::class)->readServer(self::SERVER_URL);
        $drafts = $this->drafts();

        $draft = ServiceDraftData::from([
            'id' => 'a-draft',
            'reading' => $reading,
            'accountId' => 'an-account',
        ]);

        $drafts->keep($draft);

        $this->post(route('integrations.services.sign-in', $draft->id), [
            'choice' => $reading->signIns[0]->key,
            'values' => ['token' => self::FIRST_TOKEN],
        ])->assertSessionHasNoErrors();

        $this->assertSame(
            ['forecast', 'create_alert'],
            array_column($drafts->get($draft->id)->reading->actions, 'key'),
        );
    }
}
