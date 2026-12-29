<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Menus;

use App\Http\Data\DialogReferenceData;
use App\Http\Menus\Data\MenuReferenceData;
use Domain\Integrations\Http\Dialogs\GithubProjectDialog;
use Domain\Integrations\Http\Menus\GithubRepositoriesMenu;
use Domain\Integrations\Jobs\ReadFromProvider;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(GithubRepositoriesMenu::class)]
final class GithubRepositoriesMenuTest extends EngineTestCase
{
    use SeedsIntegrations;

    public function test_a_repository_of_the_connected_account_goes_on_to_the_choice_of_its_branch(): void
    {
        $this->fakeSecrets();

        Http::fake(['api.github.com/user/repos*' => Http::response([
            [
                'full_name' => self::READABLE_REPOSITORY,
                'private' => true,
                'updated_at' => '2026-12-11T10:00:00Z',
            ],
        ])]);

        $this->fakeGithub();

        $account = $this->connectedAccount($this->actor());

        $mark = MenuReferenceData::to(GithubRepositoriesMenu::class, GithubRepositoriesMenu::SUBJECT)->mark;

        $reply = $this->menuReply($mark);

        $item = $reply['menu']['groups'][0]['items'][0];

        $choosing = route('setup.connect.github.account.repository.choose', [
            'integration' => $account->id,
            'repository' => self::READABLE_REPOSITORY,
        ]);

        $this->assertSame(self::READABLE_REPOSITORY, $item['label']);
        $this->assertSame($choosing, $item['action']['page']['href']);

        $this->assertSame(
            DialogReferenceData::to(GithubProjectDialog::class)->key,
            $reply['menu']['groups'][1]['items'][0]['action']['page']['dialog']['key'],
        );
    }

    public function test_several_accounts_each_hold_their_repositories_behind_their_name(): void
    {
        $this->fakeSecrets();
        $this->fakeGithub();

        $actor = $this->actor();

        $this->connectedAccount($actor);

        $this->namedAccount($actor, 'Build checker', 'a-second-fake-token');

        $items = $this->menuReply(
            MenuReferenceData::to(GithubRepositoriesMenu::class, GithubRepositoriesMenu::SUBJECT)->mark,
        )['menu']['groups'][0]['items'];

        $this->assertSame(['Build checker', self::FAKE_LOGIN], array_column($items, 'label'));
        $this->assertSame(self::READABLE_REPOSITORY, $items[0]['items'][0]['label']);
    }

    public function test_a_menu_whose_list_is_still_read_names_what_it_is_read_again_after(): void
    {
        $this->fakeSecrets();
        $this->fakeGithub();

        $this->connectedAccount($this->actor());

        Queue::fake([ReadFromProvider::class]);

        $mark = MenuReferenceData::to(GithubRepositoriesMenu::class, GithubRepositoriesMenu::SUBJECT)->mark;

        $this->assertNotSame([], $this->menuReply($mark)['menu']['readAgainOn']);
    }

    public function test_without_an_account_it_stays_closed(): void
    {
        $this->actor();

        $reply = $this->menuReply(
            MenuReferenceData::to(GithubRepositoriesMenu::class, GithubRepositoriesMenu::SUBJECT)->mark,
        );

        $this->assertNull($reply['menu']);
    }

    /**
     * What the server answers when the menu of the mark opens.
     *
     * @param  string  $mark
     * @return array<string, mixed>
     */
    private function menuReply(string $mark): array
    {
        $reply = [];

        $this->get('/integrations?menuOpening=1&menuTarget='.urlencode($mark))->assertInertia(
            function (AssertableInertia $page) use (&$reply): void {
                $page->reloadOnly('menuReply', function (AssertableInertia $reload) use (&$reply): void {
                    $reply = $reload->toArray()['props']['menuReply'];
                });
            },
        );

        return $reply;
    }
}
