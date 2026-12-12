<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Secrets\Contracts\SecretStorage;
use App\Engine\Testing\EngineTestCase;
use App\Engine\Testing\FakeSecretStorage;
use Domain\Integrations\Data\CreateIntegrationAccountData;
use Domain\Integrations\Data\UpdateIntegrationAccountData;
use Domain\Integrations\Enums\IntegrationProvider;
use Domain\Integrations\IntegrationsStore;
use Domain\Integrations\Resources\IntegrationAccountResource;
use Illuminate\Support\Facades\Http;
use PhpOption\None;

/**
 * What a test of the Integrations domain seeds with: GitHub's answers played with fake values, a secret store held in
 * memory, and accounts that wait or are connected.
 *
 * @phpstan-require-extends EngineTestCase
 */
trait SeedsIntegrations
{
    private const string FAKE_TOKEN = 'fake-token-for-tests';

    protected const string FAKE_LOGIN = 'octo-test';

    protected const string READABLE_REPOSITORY = 'octo-test/hello';

    /**
     * Keeps secrets in memory for the rest of the test.
     */
    protected function fakeSecrets(): FakeSecretStorage
    {
        $secrets = new FakeSecretStorage();
        $this->app->instance(SecretStorage::class, $secrets);

        return $secrets;
    }

    /**
     * Plays GitHub's API: the token belongs to the fake login and reads one repository, and nothing else.
     */
    protected function fakeGithub(): void
    {
        Http::fake([
            'api.github.com/user' => Http::response(['id' => 4242, 'login' => self::FAKE_LOGIN]),
            'api.github.com/repos/'.self::READABLE_REPOSITORY => Http::response(['full_name' => self::READABLE_REPOSITORY]),
            'api.github.com/*' => Http::response(['message' => 'Not Found'], 404),
        ]);
    }

    /**
     * A new account of the actor that waits for its token.
     */
    protected function waitingAccount(Actor $actor): IntegrationAccountResource
    {
        $data = new CreateIntegrationAccountData(IntegrationProvider::Github, None::create());

        return $this->asActor($actor, fn () => $this->domain(IntegrationsStore::class)->create($data));
    }

    /**
     * A new account of the actor, connected with the fake token.
     */
    protected function connectedAccount(Actor $actor): IntegrationAccountResource
    {
        $waiting = $this->waitingAccount($actor);
        $code = $this->codeOf($waiting->id);
        $data = UpdateIntegrationAccountData::from(['code' => $code, 'token' => self::FAKE_TOKEN]);

        return $this->domain(IntegrationsStore::class)->update($waiting->id, $data);
    }

    /**
     * The one-time code the waiting account holds.
     */
    protected function codeOf(string $accountId): string
    {
        return $this->domain(IntegrationsStore::class)->findOrFail($accountId)->oneTimeCode()->get();
    }
}
