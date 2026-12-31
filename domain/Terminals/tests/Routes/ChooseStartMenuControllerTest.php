<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Routes;

use Domain\Terminals\Http\Controllers\ChooseStartMenuController;
use Domain\Terminals\Tests\Concerns\LinksFolders;
use Domain\Terminals\Tests\Concerns\SignsInOnMachines;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ChooseStartMenuController::class)]
final class ChooseStartMenuControllerTest extends EngineTestCase
{
    /**
     * The name typed into the start screen's Name field.
     */
    private const string CHAT_NAME = 'My chat';

    use LinksFolders;
    use SignsInOnMachines;

    private const string START = '/terminal/menus/v1/start';

    public function test_choosing_another_driver_shows_that_drivers_models(): void
    {
        $key = $this->linkedFolderKey($this->actor());
        $start = $this->withToken($key)->getJson(self::START)->assertOk();

        $list = $this->withToken($key)->postJson(self::START, [
            'version' => '1',
            'screen' => 'start',
            'button' => 'driver',
            'values' => $start->json('values'),
        ])->assertSuccessful();

        $this->assertSame('start-choice', $list->json('key'));
        $this->assertSame(['claude', 'codex'], array_column($list->json('sections.1.items'), 'key'));

        $chosen = $this->withToken($key)->postJson(self::START, [
            'version' => '1',
            'screen' => 'start-choice',
            'button' => 'codex',
            'values' => $list->json('values'),
        ])->assertSuccessful();

        $this->assertSame('start', $chosen->json('key'));
        $this->assertSame('codex', $chosen->json('values.driver'));
        $this->assertStringStartsWith('gpt-', $chosen->json('values.model'));
        $this->assertNotContains('notice', $chosen->json('sections.*.type'));
    }

    public function test_the_folder_list_offers_a_separate_copy_only_in_a_git_folder(): void
    {
        $key = $this->linkedFolderKey($this->actor());
        $plain = $this->withToken($key)->getJson(self::START)->assertOk();
        $git = $this->withToken($key)->getJson(self::START.'?git=yes')->assertOk();

        $plainList = $this->withToken($key)->postJson(self::START, [
            'version' => '1',
            'screen' => 'start',
            'button' => 'folder',
            'values' => $plain->json('values'),
        ])->assertSuccessful();

        $gitList = $this->withToken($key)->postJson(self::START, [
            'version' => '1',
            'screen' => 'start',
            'button' => 'folder',
            'values' => $git->json('values'),
        ])->assertSuccessful();

        $this->assertSame(['here'], array_column($plainList->json('sections.1.items'), 'key'));
        $this->assertSame(['here', 'copy'], array_column($gitList->json('sections.1.items'), 'key'));

        $chosen = $this->withToken($key)->postJson(self::START, [
            'version' => '1',
            'screen' => 'start-choice',
            'button' => 'copy',
            'values' => $gitList->json('values'),
        ])->assertSuccessful();

        $this->assertSame('copy', $chosen->json('values.folder'));
    }

    public function test_an_old_choice_that_is_gone_is_explained_and_replaced(): void
    {
        $key = $this->linkedFolderKey($this->actor());

        $start = $this->withToken($key)->getJson(self::START.'?driver=claude&model=retired-model')->assertOk();

        $this->assertSame('notice', $start->json('sections.1.type'));
        $this->assertNotSame('retired-model', $start->json('values.model'));
    }

    public function test_a_start_on_a_screen_made_from_what_changed_since_is_refused_with_the_screen_and_a_notice(): void
    {
        $key = $this->linkedFolderKey($this->actor());
        $start = $this->withToken($key)->getJson(self::START)->assertOk();
        $values = $start->json('values');

        $values['revision'] = str_repeat('0', 64);

        $this->withExceptionHandling();

        $response = $this->withToken($key)->postJson(self::START, [
            'version' => '1',
            'screen' => 'start',
            'button' => 'driver',
            'values' => $values,
        ])->assertConflict();

        $this->assertSame('start', $response->json('key'));
        $this->assertSame('notice', $response->json('sections.1.type'));
        $this->assertSame(__('terminals.menus.start.changed.title'), $response->json('sections.1.notice.title'));

        $actual = $this->queryValueOf($response->json('refreshAddress'), 'notice');

        $this->assertSame(
            'changed',
            $actual,
        );

        $this->assertNotSame($values['revision'], $response->json('values.revision'));
    }

    /**
     * One value of the query of an address.
     */
    private function queryValueOf(string $address, string $name): string
    {
        parse_str((string) parse_url($address, PHP_URL_QUERY), $query);

        return (string) ($query[$name] ?? '');
    }

    public function test_an_option_the_list_does_not_offer_is_refused_with_the_screen_and_a_notice(): void
    {
        $key = $this->linkedFolderKey($this->actor());
        $start = $this->withToken($key)->getJson(self::START)->assertOk();

        $list = $this->withToken($key)->postJson(self::START, [
            'version' => '1',
            'screen' => 'start',
            'button' => 'model',
            'values' => $start->json('values'),
        ])->assertSuccessful();

        $this->withExceptionHandling();

        $response = $this->withToken($key)->postJson(self::START, [
            'version' => '1',
            'screen' => 'start-choice',
            'button' => 'retired-model',
            'values' => $list->json('values'),
        ])->assertUnprocessable();

        $this->assertSame('start', $response->json('key'));
        $this->assertSame(__('terminals.menus.start.refused.title'), $response->json('sections.1.notice.title'));
    }

    public function test_start_gives_the_chat_to_start_with_the_choices(): void
    {
        $key = $this->linkedFolderKey($this->actor());
        $start = $this->withToken($key)->getJson(self::START)->assertOk();

        $action = $this->withToken($key)->postJson(self::START, [
            'version' => '1',
            'screen' => 'start',
            'button' => 'start',
            'values' => $start->json('values'),
        ])->assertSuccessful();

        $this->assertSame('start', $action->json('action'));
        $this->assertSame($start->json('values.model'), $action->json('values.model'));
        $this->assertNotNull($action->json('values.skipFlag'));
        $this->assertSame($start->json('values.skipFlag'), $action->json('values.skipFlag'));
    }

    public function test_start_gives_the_name_typed_on_the_screen(): void
    {
        $key = $this->linkedFolderKey($this->actor());
        $start = $this->withToken($key)->getJson(self::START.'?name=Work')->assertOk();

        $values = [
            ...$start->json('values'),
            'name' => self::CHAT_NAME,
        ];

        $action = $this->withToken($key)->postJson(self::START, [
            'version' => '1',
            'screen' => 'start',
            'button' => 'start',
            'values' => $values,
        ])->assertSuccessful();

        $this->assertSame(self::CHAT_NAME, $action->json('values.name'));
    }

    public function test_the_permissions_row_opens_its_list_and_never_starts_the_chat(): void
    {
        $key = $this->linkedFolderKey($this->actor());
        $start = $this->withToken($key)->getJson(self::START)->assertOk();

        $list = $this->withToken($key)->postJson(self::START, [
            'version' => '1',
            'screen' => 'start',
            'button' => 'skip',
            'values' => $start->json('values'),
        ])->assertSuccessful();

        $this->assertNull($list->json('action'));
        $this->assertSame(__('terminals.menus.choice.skip.title'), $list->json('title'));
    }

    public function test_a_button_the_start_screen_does_not_have_is_refused(): void
    {
        $key = $this->linkedFolderKey($this->actor());
        $start = $this->withToken($key)->getJson(self::START)->assertOk();

        $this->withToken($key)->postJson(self::START, [
            'version' => '1',
            'screen' => 'start',
            'button' => 'unknown',
            'values' => $start->json('values'),
        ])->assertUnprocessable();
    }

    public function test_a_start_on_the_machine_offers_the_accounts_that_sign_in_anywhere_after_its_own_login(): void
    {
        $key = $this->linkedFolderKey($this->actor());

        $workId = $this->claudeAccount('Work');
        $this->claudeAccount('Renewed by its driver', ['refreshToken' => 'renews-it']);

        $start = $this->withToken($key)->getJson(self::START.'?driver=claude')->assertOk();

        $list = $this->withToken($key)->postJson(self::START, [
            'version' => '1',
            'screen' => 'start',
            'button' => 'account',
            'values' => $start->json('values'),
        ])->assertSuccessful();

        $this->assertSame('local', $start->json('values.account'));
        $this->assertSame(['local', $workId], array_column($list->json('sections.1.items'), 'key'));
    }

    public function test_a_start_on_the_machine_offers_only_its_own_login_for_a_driver_that_cannot_use_another(): void
    {
        $key = $this->linkedFolderKey($this->actor());

        $this->codexAccount('Work');

        $start = $this->withToken($key)->getJson(self::START.'?driver=codex')->assertOk();

        $list = $this->withToken($key)->postJson(self::START, [
            'version' => '1',
            'screen' => 'start',
            'button' => 'account',
            'values' => $start->json('values'),
        ])->assertSuccessful();

        $this->assertSame(['local'], array_column($list->json('sections.1.items'), 'key'));
    }
}
