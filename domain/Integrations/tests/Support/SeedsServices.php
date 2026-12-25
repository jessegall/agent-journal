<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Http\Contracts\DnsHostResolver;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Integrations\Actions\ActionApprovalGrant;
use Domain\Integrations\Actions\ActionReference;
use Domain\Integrations\Actions\ReadActionsGrant;
use Domain\Integrations\Commands\CreateDescribedService\CreateDescribedServiceCommand;
use Domain\Integrations\Commands\UpdateDescribedService\UpdateDescribedServiceCommand;
use Domain\Integrations\Data\ActionChoiceData;
use Domain\Integrations\Data\SavedSignInData;
use Domain\Integrations\Data\ServiceDraftData;
use Domain\Integrations\Dto\KeyPermit;
use Domain\Integrations\Models\DescribedService;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Support\ServiceDraftCache;
use Domain\Integrations\Support\ServiceReader;
use Domain\Integrations\Support\UserAccess;
use Domain\Profiles\Commands\AddProfileAgent\AddProfileAgentCommand;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Str;
use Inertia\Support\SessionKey;
use Tests\Support\EngineTestCase;
use Tests\Support\NamedHostResolver;

/**
 * A weather service its owner described with a spec, and agents whose profile offers its actions.
 *
 * @phpstan-require-extends EngineTestCase
 */
trait SeedsServices
{
    use SeedsProfiles;

    /**
     * The key the weather service is signed in to with.
     */
    protected const string WEATHER_KEY = 'fake-weather-key-for-tests';

    /**
     * The address of the weather service.
     */
    protected const string WEATHER_URL = 'https://api.weather.example/v1';

    /**
     * The address the weather service moves to.
     */
    protected const string MOVED_URL = 'https://api.weather.example/v2';

    /**
     * The address of an MCP server.
     */
    protected const string SERVER_URL = 'https://tools.weather.example/mcp';

    /**
     * Answers the hosts of the services with addresses, as the DNS would; one of them leads inside.
     */
    protected function setUpSeedsServices(): void
    {
        $this->app->instance(DnsHostResolver::class, new NamedHostResolver([
            'api.weather.example' => ['93.184.215.14'],
            'tools.weather.example' => ['93.184.215.15'],
            'login.weather.example' => ['93.184.215.16'],
            'inside.example' => ['93.184.215.14', '10.0.0.5'],
        ]));
    }

    /**
     * The spec of the weather service, with the given values in place of its usual ones.
     *
     * @param  array<string, mixed>  $values
     * @return string
     */
    protected function weatherSpecification(array $values = []): string
    {
        $city = [
            'name' => 'city',
            'in' => 'path',
            'required' => true,
            'schema' => [
                'type' => 'string',
                'maxLength' => 40,
            ],
        ];

        $alert = [
            'type' => 'object',
            'required' => ['city'],
            'properties' => [
                'city' => ['type' => 'string'],
                'level' => [
                    'type' => 'integer',
                    'minimum' => 1,
                    'maximum' => 5,
                ],
            ],
        ];

        return json_encode([
            'openapi' => '3.1.0',
            'info' => ['title' => 'Weather'],
            'servers' => [['url' => self::WEATHER_URL]],
            'security' => [['key' => []]],
            'components' => [
                'securitySchemes' => ['key' => [
                    'type' => 'http',
                    'scheme' => 'bearer',
                ]],
                'schemas' => ['Alert' => $alert],
            ],
            'paths' => [
                '/forecast/{city}' => [
                    'parameters' => [$city],
                    'get' => [
                        'operationId' => 'forecast',
                        'summary' => 'Read the forecast',
                        'parameters' => [[
                            'name' => 'days',
                            'in' => 'query',
                            'schema' => ['type' => 'integer'],
                        ]],
                    ],
                ],
                '/alerts' => ['post' => [
                    'operationId' => 'createAlert',
                    'summary' => 'Create an alert',
                    'requestBody' => [
                        'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/Alert']]],
                    ],
                ]],
                '/pictures' => ['post' => [
                    'operationId' => 'upload',
                    'requestBody' => [
                        'required' => true,
                        'content' => ['image/png' => ['schema' => ['type' => 'string']]],
                    ],
                ]],
            ],
            ...$values,
        ], JSON_THROW_ON_ERROR);
    }

    /**
     * The sign-in of the weather service.
     */
    protected function weatherSignIn(): SavedSignInData
    {
        return SavedSignInData::from(['values' => ['key' => self::WEATHER_KEY]]);
    }

    /**
     * The actor's account of the weather service, signed in, with everything it can do.
     */
    protected function weatherAccount(Actor $actor): IntegrationAccount
    {
        $draft = $this->weatherDraft($this->weatherSpecification());
        $service = $draft->toService('Weather', ActionChoiceData::from(['isAll' => true]));

        $this->asActor($actor, fn () => $this->dispatch(new CreateDescribedServiceCommand($service)));

        return IntegrationAccount::query()->findOrFail($draft->accountId);
    }

    /**
     * The permit of the user of the account to open its key.
     */
    protected function permitOf(IntegrationAccount $account): KeyPermit
    {
        $user = $this->app->make(ActorResolver::class)->actorOf($account->actor_id);

        return $this->app->make(UserAccess::class)->permitFor($user, $account);
    }

    /**
     * Checks that the agents of the chat use the account, and those of no other chat.
     */
    protected function assertUsedOnlyIn(string $chatId, IntegrationAccount $account): void
    {
        $account->refresh();

        $this->assertFalse($account->isUsedElsewhere($chatId));
        $this->assertTrue($account->isUsedElsewhere('another chat'));
    }

    /**
     * The described service of the account, as it is now.
     */
    protected function serviceOf(IntegrationAccount $account): DescribedService
    {
        return DescribedService::ofAccount($account->id);
    }

    /**
     * What was read of the spec, signed in, for a new account or in the place of one.
     *
     * @param  string  $specification
     * @param  Option<IntegrationAccount>  $replaced
     * @return ServiceDraftData
     */
    protected function weatherDraft(string $specification, Option $replaced = new None()): ServiceDraftData
    {
        $reading = $this->app->make(ServiceReader::class)->readSpecification($specification);
        $id = Str::lower((string) Str::ulid());

        return ServiceDraftData::from([
            'id' => $id,
            'reading' => $reading,
            'accountId' => $replaced->map(
                static fn (IntegrationAccount $account): string => $account->id,
            )->getOrElse($id),
            'isReplacement' => $replaced->isDefined(),
            'version' => $replaced->map(
                fn (IntegrationAccount $account): int => $this->serviceOf($account)->version,
            )->getOrElse(1),
        ])->withSignIn($reading->signIns[0]->key, $this->weatherSignIn());
    }

    /**
     * The service with an alert that takes other values.
     */
    protected function draftWithChangedAlert(IntegrationAccount $account): ServiceDraftData
    {
        $specification = json_decode($this->weatherSpecification(), true, flags: JSON_THROW_ON_ERROR);

        $specification['components']['schemas']['Alert']['properties']['level']['maximum'] = 9;

        return $this->weatherDraft(json_encode($specification, JSON_THROW_ON_ERROR), new Some($account));
    }

    /**
     * Saves everything the draft can do in the place of what the account offered.
     */
    protected function replaceService(IntegrationAccount $account, ServiceDraftData $draft): void
    {
        $service = $draft->toService('Weather', ActionChoiceData::from(['isAll' => true]));

        $this->dispatch(new UpdateDescribedServiceCommand($this->serviceOf($account)->id, $service));
    }

    /**
     * The drafts of the signed in browser, which every request of the test comes from.
     */
    protected function drafts(): ServiceDraftCache
    {
        $session = $this->app->make(Session::class);

        $session->start();

        $this->withCookie($session->getName(), $session->getId());

        return $this->app->make(ServiceDraftCache::class);
    }

    /**
     * The id of the record the dialog is about that the last request opened.
     */
    protected function openedDialogRecord(): string
    {
        return data_get(session(SessionKey::FLASH_DATA), 'dialog.recordId');
    }

    /**
     * The name an agent calls the account's action by.
     */
    protected function nameOf(IntegrationAccount $account, string $key): string
    {
        $action = array_find(
            $this->serviceOf($account)->definition->actions,
            static fn (object $action): bool => $action->key === $key,
        );

        return new ActionReference($account->id, $action->version, $key)->text();
    }

    /**
     * Puts the agent on a new profile that lets it read without asking and prepare what is asked for.
     *
     * @param  Actor  $agent
     * @param  list<string>  $reads
     * @param  list<string>  $prepares
     * @param  array<string, mixed>  $access
     * @return string
     */
    protected function offer(Actor $agent, array $reads = [], array $prepares = [], array $access = []): string
    {
        $grants = [
            ReadActionsGrant::KEY => $reads,
            ActionApprovalGrant::KEY => $prepares,
        ];

        return $this->asActor($this->newActor(), function () use ($agent, $access, $grants): string {
            $profile = $this->profile([
                'name' => Str::random(8),
                'access' => [
                    ...$access,
                    'grants' => $grants,
                ],
            ]);

            $this->dispatch(new AddProfileAgentCommand($profile->id, $agent->actorId()));

            return $profile->id;
        });
    }

    /**
     * Has the agent work in a chat of the owner of the account.
     */
    protected function workForOwnerOf(IntegrationAccount $account, Actor $agent): void
    {
        $owner = $this->app->make(ActorResolver::class)->actorOf($account->owner_actor_id);
        $chat = $this->domain(InboxesApi::class)->createFor($owner, 'Weather', [$owner, $agent]);

        $this->workInRun($agent, $chat->id);
    }
}
