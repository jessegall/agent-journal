<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Pages;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Engine\Domains\DomainRegistry;
use App\Engine\Drivers\Accounts\Commands\CreateAccount\CreateAccountCommand;
use App\Engine\Drivers\Accounts\Data\CreateAccountData;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Http\Pages\ChatNewPage;
use Domain\Projects\ProjectsDomain;
use Inertia\Testing\AssertableInertia;

#[Tests(ChatNewPage::class)]
final class ChatNewPageTest extends EngineTestCase
{
    public function test_the_form_offers_each_account_with_its_models_and_efforts(): void
    {
        config(['journal.accounts.root' => storage_path('framework/testing/accounts-'.uniqid())]);

        $actorId = $this->actor()->getKey();

        $data = CreateAccountData::from([
            'provider' => new ClaudeAccountProvider(),
            'label' => 'Main',
            'secret' => 'a-setup-token',
        ]);

        $this->dispatch(new CreateAccountCommand('01JAAAAAAAAAAAAAAAAAAAAAAA', $data));

        $this->get('/chats/new')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('chat/New')
            ->where('form.accounts.0.label', 'Main')
            ->where('form.accounts.0.models', new ClaudeAccountProvider()->modelKeys())
            ->where('form.accounts.0.efforts', new ClaudeAccountProvider()->effortKeys())
            ->where('form.url', route('chats.store'))
            ->where('form.defaultProfile', null));
    }

    public function test_without_projects_the_form_offers_no_project(): void
    {
        config(['journal.domains' => array_values(array_diff(config('journal.domains'), [ProjectsDomain::class]))]);

        $this->app->forgetInstance(DomainRegistry::class);

        $this->actor();

        $this->get('/chats/new')->assertInertia(fn (AssertableInertia $page) => $page->where('form.projects', []));
    }
}
