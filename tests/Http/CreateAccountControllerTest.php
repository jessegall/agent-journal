<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Actors\Commands\CreateFirstUser\CreateFirstUserCommand;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Http\Controllers\Setup\CreateAccountController;

#[Tests(CreateAccountController::class)]
final class CreateAccountControllerTest extends EngineTestCase
{
    public function test_a_pasted_api_key_connects_a_codex_account_and_goes_back_with_a_notice(): void
    {
        $root = storage_path('framework/testing/accounts-'.uniqid());

        config(['journal.accounts.root' => $root]);

        $user = $this->dispatch(new CreateFirstUserCommand('Ada', 'Lovelace', 'ada@example.com', 'secret-words'));

        $account = [
            'provider' => 'codex',
            'label' => 'Work',
            'secret' => ' an-api-key ',
        ];

        $response = $this->actingAs($user)->from('/setup/accounts')->post('/setup/accounts', $account);

        $created = Account::query()->sole();

        $response->assertRedirect('/setup/accounts')->assertInertiaFlash('notice', $created->asResource()->connectedNotice());

        $login = json_decode((string) file_get_contents("{$root}/{$created->id}/auth.json"), true);

        $this->assertSame(['OPENAI_API_KEY' => 'an-api-key'], $login);
    }

    public function test_a_provider_the_journal_does_not_run_is_refused(): void
    {
        $user = $this->dispatch(new CreateFirstUserCommand('Ada', 'Lovelace', 'ada@example.com', 'secret-words'));

        $this->withExceptionHandling();

        $account = [
            'provider' => 'gemini',
            'label' => 'Work',
            'secret' => 'a-key',
        ];

        $this->actingAs($user)->from('/setup/accounts')->post('/setup/accounts', $account)->assertSessionHasErrors('provider');

        $this->assertSame(0, Account::query()->count());
    }
}
