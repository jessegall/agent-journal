<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Pages;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Http\Pages\ScriptChatStartPage;
use Domain\Chat\Tests\Support\SeedsAccount;
use Domain\Chat\Tests\Support\SeedsScript;
use Inertia\Testing\AssertableInertia;

#[Tests(ScriptChatStartPage::class)]
final class ScriptChatStartPageTest extends EngineTestCase
{
    use SeedsAccount;
    use SeedsScript;

    public function test_the_box_that_starts_a_chat_needs_an_account(): void
    {
        $this->actor();
        $script = $this->script();
        $address = route('scripts.chat.start', $script->id);

        $this->get($address)->assertInertia(fn (AssertableInertia $page) => $page
            ->where('panels.openKey', 'chat')
            ->where('start.hasAccount', false)
            ->where('start.addAccountHref', route('accounts.index'))
            ->etc());

        $this->codexAccount();

        $this->get($address)->assertInertia(fn (AssertableInertia $page) => $page
            ->where('start.hasAccount', true)
            ->where('start.url', route('scripts.chat.store', $script->id))
            ->etc());
    }
}
