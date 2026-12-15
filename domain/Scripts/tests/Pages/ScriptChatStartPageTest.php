<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Pages;

use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Scripts\Http\Pages\ScriptChatStartPage;
use Domain\Scripts\Tests\Support\SeedsScripts;
use Inertia\Testing\AssertableInertia;

#[PageTest(ScriptChatStartPage::class)]
final class ScriptChatStartPageTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsScripts;

    public function test_the_box_that_starts_a_chat_needs_an_account(): void
    {
        $this->actor();

        $script = $this->script();
        $address = route('scripts.chat.start', $script->id);

        $this->get($address)->assertInertia(fn (AssertableInertia $page) => $page
            ->where('panel.openKey', 'chat')
            ->where('start.hasAccount', false)
            ->where('start.addAccountHref', route('accounts.index'))
            ->etc());

        $this->codexAccount('Work');

        $this->get($address)->assertInertia(fn (AssertableInertia $page) => $page
            ->where('start.hasAccount', true)
            ->where('start.url', route('scripts.chat.store', $script->id))
            ->etc());
    }
}
