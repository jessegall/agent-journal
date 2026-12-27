<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Http;

use App\Engine\Options\Some;
use App\Engine\SignIns\Dto\SignIn;
use App\Engine\SignIns\Dto\SignInDetails;
use Domain\Integrations\Commands\ConnectGitServer\ConnectGitServerCommand;
use Domain\Integrations\Enums\KeyScope;
use Domain\Integrations\Http\Controllers\ConnectGitServerController;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Services\GitlabVersionControl;
use Domain\Integrations\Tests\Support\PlaysGitlab;
use Domain\Integrations\Tests\Support\PlaysGitServer;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ConnectGitServerController::class)]
final class ConnectGitServerControllerTest extends EngineTestCase
{
    use PlaysGitlab;
    use PlaysGitServer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fakeSecrets();
        $this->playGitServer();
        $this->actor();
    }

    public function test_a_user_connects_a_server_and_sees_the_account(): void
    {
        $response = $this->post(route('integrations.git-servers.store', 'git'), ['answers' => $this->values()]);

        $response->assertRedirect(route('integrations.show', IntegrationAccount::query()->sole()->id));
        $this->get((string) $response->headers->get('Location'))->assertOk();
    }

    public function test_a_user_connects_gitlab_and_sees_how_far_the_key_reaches_and_when_it_ends(): void
    {
        $this->playGitlab();

        $this->post(route('integrations.git-servers.store', 'gitlab'), ['answers' => ['key' => self::GITLAB_KEY]])
            ->assertRedirect();

        $account = IntegrationAccount::query()->sole();

        $this->assertSame(GitlabVersionControl::KEY, $account->provider);
        $this->assertSame('gitlab.com', $account->server->get());
        $this->assertSame(KeyScope::Full, $account->key_scope->get());
        $this->assertSame('2027-03-12', $account->key_ends_on->get());
    }

    public function test_connecting_gitlab_as_the_user_of_a_git_server_keeps_that_account(): void
    {
        $this->playGitlab();

        $user = $this->current()->actor();
        $details = new SignInDetails(new Some(self::GITLAB_USER), new Some(GitlabVersionControl::HOST));
        $first = $this->dispatch(new ConnectGitServerCommand(new SignIn(self::SERVER_KEY, $details)));

        $this->assertSame($first->id, $this->gitlabAccount($user)->id);
        $this->assertSame(GitlabVersionControl::KEY, IntegrationAccount::query()->sole()->provider);
    }

    public function test_a_service_without_a_form_here_is_not_found(): void
    {
        $this->withExceptionHandling();

        $this->post(route('integrations.git-servers.store', 'github'), ['answers' => []])->assertNotFound();
    }

    public function test_a_wrong_key_stands_at_its_field_and_is_not_repeated(): void
    {
        $this->withExceptionHandling();

        $this->post(route('integrations.git-servers.store', 'git'), ['answers' => $this->values('another-key')])
            ->assertSessionHasErrors('key');

        $this->assertDatabaseCount('integration_accounts', 0);
        $this->assertStringNotContainsString('another-key', json_encode(session()->all(), JSON_THROW_ON_ERROR));
    }

    /**
     * What the user fills in.
     *
     * @return array<string, string>
     */
    private function values(string $key = self::SERVER_KEY): array
    {
        return [
            'repository' => 'https://'.self::SERVER.'/'.self::WRITABLE,
            'username' => self::SERVER_USER,
            'key' => $key,
        ];
    }
}
