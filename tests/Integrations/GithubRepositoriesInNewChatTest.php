<?php

declare(strict_types=1);

namespace Tests\Integrations;

use App\Http\Menus\Data\MenuReferenceData;
use Domain\Integrations\Http\Menus\GithubRepositoriesMenu;
use Domain\Integrations\Http\Setups\GithubSetupOption;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(GithubSetupOption::class)]
final class GithubRepositoriesInNewChatTest extends EngineTestCase
{
    use SeedsIntegrations;

    public function test_a_new_chat_offers_the_repositories_of_the_connected_account_as_its_project(): void
    {
        $this->fakeSecrets();
        $this->fakeGithub();

        $this->connectedAccount($this->actor());

        $mark = MenuReferenceData::to(GithubRepositoriesMenu::class, GithubRepositoriesMenu::SUBJECT)->mark;

        $this->get('/chats/new')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('projectOptions.projects', fn (Collection $ways): bool => $ways->contains('menu.mark', $mark)));
    }
}
