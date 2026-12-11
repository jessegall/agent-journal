<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Pages;

use App\Engine\Drivers\Accounts\Commands\CreateAccount\CreateAccountCommand;
use App\Engine\Drivers\Accounts\Data\CreateAccountData;
use App\Engine\Drivers\Accounts\Enums\AccountProvider;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Http\Pages\ChatNewPage;
use Inertia\Testing\AssertableInertia;

#[Tests(ChatNewPage::class)]
final class ChatNewPageTest extends EngineTestCase
{
    public function test_the_form_offers_each_account_with_its_models_and_efforts(): void
    {
        config(['journal.accounts.root' => storage_path('framework/testing/accounts-'.uniqid())]);
        $actorId = $this->actor()->getKey();
        $account = new CreateAccountData('01JAAAAAAAAAAAAAAAAAAAAAAA', AccountProvider::Claude, 'Main', 'a-setup-token');
        $this->dispatch(new CreateAccountCommand($actorId, $account));

        $this->get('/chats/new')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('chat/New')
            ->where('form.accounts.0.label', 'Main')
            ->where('form.accounts.0.models', AccountProvider::Claude->models())
            ->where('form.accounts.0.efforts', AccountProvider::Claude->efforts())
            ->where('form.url', route('chats.store'))
            ->where('form.defaultProfile', null));
    }
}
