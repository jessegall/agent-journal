<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Actions;

use Closure;
use Domain\Integrations\Actions\ActionReference;
use Domain\Integrations\Actions\ActionRequestBuilder;
use Domain\Integrations\Actions\ActionSender;
use Domain\Integrations\Data\ActionOutputData;
use Domain\Integrations\Exceptions\ActionRefused;
use Domain\Integrations\Tests\Support\OffersActions;
use Domain\Integrations\Tests\Support\SeedsServices;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ActionSender::class)]
final class ActionSenderTest extends EngineTestCase
{
    use OffersActions;
    use SeedsServices;

    public function test_the_request_goes_to_the_reviewed_address_with_the_saved_sign_in(): void
    {
        Http::fake(['api.weather.example/*' => Http::response(['sky' => 'clear'])]);

        $output = $this->send('forecast', ['city' => 'Gent']);

        $this->assertSame('{"sky":"clear"}', $output->text);
        $this->assertFalse($output->isFailure);

        Http::assertSent(static fn (Request $request): bool => $request->method() === 'GET'
            && $request->url() === self::WEATHER_URL.'/forecast/Gent'
            && $request->hasHeader('Authorization', 'Bearer '.self::WEATHER_KEY));
    }

    public function test_an_output_that_repeats_the_key_is_refused(): void
    {
        Http::fake(['api.weather.example/*' => Http::response(['you sent' => self::WEATHER_KEY])]);

        $this->assertRefusedAs(ActionRefused::unsafeOutput());
    }

    public function test_a_long_output_is_cut_and_hidden_marks_are_taken_out(): void
    {
        Http::fake(['api.weather.example/*' => Http::response("a\u{202E}b".str_repeat('x', 20_000))]);

        $output = $this->send('forecast', ['city' => 'Gent']);

        $this->assertTrue($output->isCut);
        $this->assertSame(16_384, strlen($output->text));
        $this->assertStringStartsWith('abx', $output->text);
    }

    public function test_a_redirect_an_ended_sign_in_a_limit_and_a_failing_service_each_say_so(): void
    {
        Http::fake(['api.weather.example/*' => Http::sequence()
            ->push('', 302, ['Location' => 'https://other.example'])
            ->push('', 401)
            ->push('', 429)
            ->push('', 503)]);

        $this->assertRefusedAs(ActionRefused::unsafeOutput());
        $this->assertRefusedAs(ActionRefused::signedOut());
        $this->assertRefusedAs(ActionRefused::throttled());
        $this->assertRefusedAs(ActionRefused::unreachable());

        Http::assertSentCount(4);
    }

    public function test_nothing_is_sent_once_the_agent_may_no_longer_use_it(): void
    {
        Http::fake();

        $this->assertRefusedAs(ActionRefused::unavailable(), static fn () => throw ActionRefused::unavailable());

        Http::assertNothingSent();
    }

    /**
     * The answer to the action of a weather account.
     *
     * @param  string  $key
     * @param  array<string, mixed>  $arguments
     * @param  Closure(): void  $assertStillAllowed
     * @return ActionOutputData
     */
    private function send(
        string $key,
        array $arguments,
        Closure $assertStillAllowed = static function (): void {},
    ): ActionOutputData {
        $this->fakeSecrets();

        $account = $this->weatherAccount($this->newActor());
        $offer = $this->serviceOf($account)->offer(new ActionReference($account->id, 1, $key), false)->get();
        $request = $this->app->make(ActionRequestBuilder::class)->build($offer->action, $arguments);

        return $this->app->make(ActionSender::class)->send($offer, $this->permitOf($account), $request, $assertStillAllowed);
    }

    /**
     * Expects reading the forecast to be refused for the reason.
     *
     * @param  ActionRefused  $expected
     * @param  Closure(): void  $assertStillAllowed
     * @return void
     */
    private function assertRefusedAs(
        ActionRefused $expected,
        Closure $assertStillAllowed = static function (): void {},
    ): void {
        try {
            $this->send('forecast', ['city' => 'Gent'], $assertStillAllowed);
        } catch (ActionRefused $refused) {
            $this->assertSame($expected->refusal, $refused->refusal);

            return;
        }

        $this->fail('The request was not refused.');
    }
}
