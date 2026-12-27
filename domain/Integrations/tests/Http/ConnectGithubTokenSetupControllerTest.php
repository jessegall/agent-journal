<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Http;

use App\Http\Data\DialogReferenceData;
use Domain\Integrations\Enums\IntegrationAccountStatus;
use Domain\Integrations\Http\Controllers\ConnectGithubTokenSetupController;
use Domain\Integrations\Http\Dialogs\GithubCommandDialog;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ConnectGithubTokenSetupController::class)]
final class ConnectGithubTokenSetupControllerTest extends EngineTestCase
{
    use SeedsIntegrations;

    private const string PASTED_TOKEN = 'a-pasted-fake-token';

    public function test_a_token_github_accepts_connects_the_account(): void
    {
        $this->fakeSecrets();
        $this->fakeGithub();

        $this->actor();

        $this->post(route('setup.connect.github.account.store'), [
            'token' => self::PASTED_TOKEN,
            'next' => '/setup/github/repositories',
        ])->assertRedirect(route('setup.connect.github.repositories'));

        $this->assertDatabaseHas('integration_accounts', ['login' => self::FAKE_LOGIN]);
    }

    public function test_without_a_token_the_account_waits_for_the_command(): void
    {
        $this->actor();

        $this->post(
            route('setup.connect.github.account.store'),
            ['next' => '/setup/github/command'],
        )->assertRedirect(route('setup.connect.github.command'));

        $this->assertDatabaseHas('integration_accounts', ['status' => IntegrationAccountStatus::Waiting->value]);
    }

    public function test_the_command_way_chosen_again_after_back_goes_on_with_the_same_account(): void
    {
        $this->actor();

        $this->post(
            route('setup.connect.github.account.store'),
            ['next' => '/setup/github/command'],
        )->assertRedirect(route('setup.connect.github.command'));

        $this->post(
            route('setup.connect.github.account.store'),
            ['next' => '/setup/github/command'],
        )->assertRedirect(route('setup.connect.github.command'));

        $this->assertDatabaseCount('integration_accounts', 1);
    }

    public function test_the_command_way_chosen_again_after_the_command_ran_out_shows_a_new_command(): void
    {
        $this->actor();

        $next = ['nextDialog' => DialogReferenceData::to(GithubCommandDialog::class)->key];

        $this->post(route('setup.connect.github.account.store'), $next);

        $this->travel(11)->minutes();

        $this->post(route('setup.connect.github.account.store'), $next);

        $this->assertDialog(route('projects.index'), DialogReferenceData::to(
            GithubCommandDialog::class,
        ), fn (AssertableInertia $page) => $page
            ->where('dialog.githubCommand.command', fn (string $command) => $command !== '')
            ->etc());

        $this->assertDatabaseCount('integration_accounts', 1);
    }

    public function test_another_account_is_connected_beside_the_first_by_token_and_by_command(): void
    {
        $this->fakeSecrets();
        $this->fakeGithub();

        $first = $this->connectedAccount($this->actor());

        $this->post(route('setup.connect.github.account.store'), [
            'name' => 'Build checker',
            'token' => self::PASTED_TOKEN,
            'next' => '/setup/github/repositories',
        ])->assertRedirect(route('setup.connect.github.repositories'));

        $this->assertDatabaseHas('integration_accounts', ['name' => 'Build checker']);

        $this->post(route('setup.connect.github.account.store'), ['next' => '/setup/github/command'])
            ->assertRedirect(route('setup.connect.github.command'));

        $this->assertDatabaseCount('integration_accounts', 3);
        $this->assertDatabaseHas('integration_accounts', [
            'id' => $first->id,
            'status' => IntegrationAccountStatus::Connected->value,
        ]);
    }

    public function test_a_token_github_refuses_goes_back_with_why(): void
    {
        $this->withExceptionHandling();

        $this->fakeSecrets();
        Http::fake(['api.github.com/*' => Http::response(['message' => 'Bad credentials'], 401)]);

        $this->actor();

        $this->from(route('setup.connect.github.token'))->post(route('setup.connect.github.account.store'), [
            'token' => self::PASTED_TOKEN,
            'next' => '/setup/github/repositories',
        ])
            ->assertRedirect(route('setup.connect.github.token'))
            ->assertSessionHasErrors('token');

        $this->assertDatabaseCount('integration_accounts', 0);
    }
}
