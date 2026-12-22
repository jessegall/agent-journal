<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Support;

use App\Engine\Http\Contracts\DnsHostResolver;
use Domain\Integrations\Data\IntegrationManifestData;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\IntegrationRegistry;
use Domain\Integrations\Support\IntegrationClient;
use Illuminate\Support\Facades\Http;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;
use Tests\Support\NamedHostResolver;

#[Tests(IntegrationClient::class)]
final class IntegrationClientTest extends EngineTestCase
{
    use SeedsIntegrations;

    /**
     * The token of the tests.
     */
    private const string TOKEN = 'a-token-for-the-client-tests';

    public function test_a_token_gives_its_id_and_login(): void
    {
        $this->fakeGithub();

        $identity = $this->client()->identityOf($this->github(), self::TOKEN);

        $this->assertSame('4242', $identity->remoteId);
        $this->assertSame(self::FAKE_LOGIN, $identity->login);
    }

    public function test_too_many_requests_and_a_burst_limit_with_quota_left_mean_wait(): void
    {
        $bursts = ['message' => 'You have exceeded a secondary rate limit.'];

        Http::fake([
            'api.github.com/user' => Http::sequence()
                ->push([], 429, ['Retry-After' => '60'])
                ->push($bursts, 403, ['X-RateLimit-Remaining' => '4999']),
        ]);

        $this->assertRefusedAs('integration.throttled');
        $this->assertRefusedAs('integration.throttled');
    }

    public function test_a_token_the_service_turns_down_is_refused_and_a_failing_service_asks_to_try_again(): void
    {
        Http::fake([
            'api.github.com/user' => Http::sequence()
                ->push(['message' => 'Bad credentials'], 401)
                ->push([], 503),
        ]);

        $this->assertRefusedAs('integration.token_refused');
        $this->assertRefusedAs('integration.not_answering');
    }

    public function test_a_redirect_is_never_followed(): void
    {
        Http::fake([
            'api.github.com/user' => Http::response('', 302, ['Location' => 'https://elsewhere.example/user']),
            '*' => Http::response([
                'id' => 1,
                'login' => 'elsewhere',
            ]),
        ]);

        $this->assertRefusedAs('integration.wrong_answer');
        Http::assertSentCount(1);
    }

    public function test_an_answer_past_its_limit_or_with_hidden_characters_or_the_token_is_refused(): void
    {
        $padding = str_repeat('x', IntegrationClient::RECORD_BYTE_LIMIT);

        Http::fake([
            'api.github.com/user' => Http::sequence()
                ->push([
                    'id' => 1,
                    'login' => 'octo',
                    'bio' => $padding,
                ])
                ->push([
                    'id' => 1,
                    'login' => "octo\u{202E}",
                ])
                ->push([
                    'id' => 1,
                    'login' => self::TOKEN,
                ])
                ->push([
                    'id' => -1,
                    'login' => 'octo',
                ]),
        ]);

        $this->assertRefusedAs('integration.wrong_answer');
        $this->assertRefusedAs('integration.wrong_answer');
        $this->assertRefusedAs('integration.wrong_answer');
        $this->assertRefusedAs('integration.wrong_answer');
    }

    public function test_a_list_gives_its_first_20_items_and_fails_whole_on_a_broken_one_among_them(): void
    {
        $good = [
            'full_name' => 'octo/hello',
            'updated_at' => '2026-12-01',
        ];

        $twentyOne = [...array_fill(0, 20, $good), ['full_name' => 'octo/late']];

        $brokenTwentieth = [...array_fill(0, 19, $good), ['updated_at' => '2026-12-01']];

        Http::fake([
            'api.github.com/user/repos*' => Http::sequence()
                ->push($twentyOne)
                ->push($brokenTwentieth)
                ->push([[
                    'full_name' => self::TOKEN,
                    'updated_at' => '2026-12-01',
                ]]),
        ]);

        $github = $this->github();
        $read = $github->tool('repositories');
        $items = $this->client()->itemsOf($github, $read, self::TOKEN);

        $this->assertCount(IntegrationClient::ITEM_LIMIT, $items);
        $this->assertSame('octo/hello', $items[19]->title);

        foreach (range(1, 2) as $attempt) {
            try {
                $this->client()->itemsOf($github, $read, self::TOKEN);

                $this->fail("Broken list {$attempt} was read.");
            } catch (IntegrationAccountRefused $refusal) {
                $this->assertSame('integration.wrong_answer', $refusal->refusal);
            }
        }
    }

    public function test_a_graphql_service_signs_in_and_reads_with_the_raw_key(): void
    {
        $this->fakeLinear();

        $linear = $this->app->make(IntegrationRegistry::class)->get('linear');
        $identity = $this->client()->identityOf($linear, self::TOKEN);
        $items = $this->client()->itemsOf($linear, $linear->tool('issues'), self::TOKEN);

        $this->assertSame('lin-7', $identity->remoteId);
        $this->assertSame(self::LINEAR_ISSUE, $items[0]->detail);
        Http::assertSent(static fn ($request): bool => $request->header('Authorization') === [self::TOKEN]);
    }

    public function test_graphql_errors_refuse_even_beside_data(): void
    {
        $this->offerLinearToo();
        $linear = $this->app->make(IntegrationRegistry::class)->get('linear');

        Http::fake([
            'api.linear.app/graphql' => Http::sequence()
                ->push(['errors' => [['extensions' => ['code' => 'RATELIMITED']]]], 400)
                ->push(['errors' => [['extensions' => ['code' => 'AUTHENTICATION_ERROR']]]], 400)
                ->push([
                    'data' => [
                        'viewer' => [
                            'id' => 'lin-7',
                            'name' => 'Ada',
                        ],
                    ],
                    'errors' => [['message' => 'partial']],
                ]),
        ]);

        foreach (['integration.throttled', 'integration.token_refused', 'integration.wrong_answer'] as $expected) {
            try {
                $this->client()->identityOf($linear, self::TOKEN);

                $this->fail("{$expected} was not refused.");
            } catch (IntegrationAccountRefused $refusal) {
                $this->assertSame($expected, $refusal->refusal);
            }
        }
    }

    public function test_a_host_that_leads_to_a_private_address_gets_no_request(): void
    {
        Http::fake();

        $this->app->instance(DnsHostResolver::class, new NamedHostResolver(['api.github.com' => ['10.0.0.5']]));

        $this->assertRefusedAs('integration.not_public');
        Http::assertNothingSent();
    }

    public function test_a_request_carries_the_token_to_the_checked_host_only(): void
    {
        $this->fakeGithub();

        $this->client()->identityOf($this->github(), self::TOKEN);

        Http::assertSent(static fn ($request): bool => $request->url() === 'https://api.github.com/user'
            && $request->hasHeader('Authorization', 'Bearer '.self::TOKEN));
    }

    /**
     * Asserts that asking who the token belongs to is refused with the refusal of the code.
     */
    private function assertRefusedAs(string $refusal): void
    {
        try {
            $this->client()->identityOf($this->github(), self::TOKEN);

            $this->fail('The identity was answered.');
        } catch (IntegrationAccountRefused $refused) {
            $this->assertSame($refusal, $refused->refusal);
        }
    }

    /**
     * The client under test.
     */
    private function client(): IntegrationClient
    {
        return $this->app->make(IntegrationClient::class);
    }

    /**
     * GitHub as its shipped file offers it.
     */
    private function github(): IntegrationManifestData
    {
        return $this->app->make(IntegrationRegistry::class)->get(IntegrationManifestData::GITHUB);
    }
}
