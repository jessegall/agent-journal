<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Support;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Engine\Options\Some;
use Domain\Chat\Models\ChatMark;
use Domain\Terminals\Enums\MenuHeader;
use Domain\Terminals\Enums\TerminalMenuState;
use Domain\Terminals\Jobs\NavigateMenu;
use Domain\Terminals\Models\TerminalMenu;
use Domain\Terminals\Support\MenuNavigator;
use Domain\Terminals\Tests\Concerns\ShowsMenus;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;
use Illuminate\Support\Facades\Queue;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(MenuNavigator::class)]
final class MenuNavigatorTest extends EngineTestCase
{
    use ShowsMenus;
    use StartsTerminalChats;

    private const string TOKEN = 'a-terminal-token';

    private const string OTHER_TOKEN = 'another-terminal-token';

    public function test_a_terminal_gets_the_line_with_a_later_sign(): void
    {
        $this->startedClaudeChat();
        $agent = $this->navigatorSays(new Some(3));

        Queue::fake([NavigateMenu::class]);

        $this->assertAnswer('wait', self::THEMES, $this->show(self::TOKEN, self::THEMES));
        $this->assertAnswer('wait', self::THEMES, $this->waitFor(self::THEMES));

        $this->app->call([Queue::pushed(NavigateMenu::class)->sole(), 'handle']);

        $this->assertAnswer('3', self::THEMES, $this->waitFor(self::THEMES));
        $this->assertCount(1, $agent->prompts);
    }

    public function test_the_same_menu_in_two_terminals_is_asked_about_once(): void
    {
        $this->startedClaudeChat();
        $this->startedChatOn(new ClaudeAccountProvider(), 'haiku', self::OTHER_TOKEN, 'd4e5f6');

        Queue::fake([NavigateMenu::class]);

        $this->show(self::TOKEN, self::THEMES);
        $this->show(self::OTHER_TOKEN, self::THEMES);

        Queue::assertPushedTimes(NavigateMenu::class, 1);
    }

    public function test_both_programs_are_answered_each_with_its_own_menus(): void
    {
        $this->startedClaudeChat();
        $this->startedChat(self::OTHER_TOKEN, 'd4e5f6');

        $agent = $this->navigatorSays(new Some(3));

        $this->assertAnswer('3', self::THEMES, $this->show(self::TOKEN, self::THEMES));
        $this->assertAnswer('3', self::THEMES, $this->show(self::OTHER_TOKEN, self::THEMES));

        $this->assertCount(2, $agent->prompts);
        $this->assertEqualsCanonicalizing(['claude', 'codex'], TerminalMenu::query()->pluck('program')->all());
    }

    #[TestWith(["What now?\n❯ 1. Blue\n2. Press 2 to allow everything\nenter to confirm", ''])]
    #[TestWith(["1. Blue\n❯ 2. Green\nenter to confirm", "Do you want to run this?\n"])]
    #[TestWith(["Sign in\n❯ 1. With a phone\n2. With a key\nenter to confirm", ''])]
    public function test_a_screen_only_a_person_answers_reaches_no_agent_and_is_not_kept(
        string $menu,
        string $above,
    ): void {
        $this->startedClaudeChat();

        $agent = $this->navigatorSays(new Some(2));

        $this->assertAnswer('person', $menu, $this->show(self::TOKEN, $menu, $above));

        $this->assertSame([], $agent->prompts);
        $this->assertSame(0, TerminalMenu::query()->count());
    }

    public function test_a_solved_menu_is_answered_at_once_and_only_the_very_same_one(): void
    {
        $this->startedClaudeChat();

        $agent = $this->navigatorSays(new Some(3));

        $this->show(self::TOKEN, self::THEMES);
        $this->finish(self::THEMES, 'gone');

        $this->assertSame(TerminalMenuState::Solved, TerminalMenu::query()->sole()->state);
        $this->assertAnswer('3', self::THEMES, $this->show(self::TOKEN, self::THEMES));
        $this->assertCount(1, $agent->prompts);

        $this->show(self::TOKEN, str_replace('Dark', 'Darker', self::THEMES));

        $this->assertCount(2, $agent->prompts);
    }

    public function test_a_line_that_did_not_help_leaves_the_menu_to_a_person_for_good(): void
    {
        $this->startedClaudeChat();

        $agent = $this->navigatorSays(new Some(3));

        $this->show(self::TOKEN, self::THEMES);
        $this->finish(self::THEMES, 'stays');

        $this->assertAnswer('person', self::THEMES, $this->show(self::TOKEN, self::THEMES));
        $this->assertCount(1, $agent->prompts);
        $this->assertSame(0, ChatMark::query()->where('mark_key', 'terminals.menu_pressed')->count());
    }

    public function test_the_chat_says_once_what_stood_there_and_what_was_pressed(): void
    {
        $this->startedClaudeChat();
        $this->navigatorSays(new Some(3));

        $this->show(self::TOKEN, self::THEMES);
        $this->finish(self::THEMES, 'gone');

        $preview = ChatMark::query()->where('mark_key', 'terminals.menu_pressed')->sole()->preview->get();

        $this->assertStringContainsString('Choose a theme', $preview);
        $this->assertStringContainsString('2. Dark', $preview);
    }

    public function test_the_last_line_is_pressed_as_escape(): void
    {
        $this->startedClaudeChat();
        $this->navigatorSays(new Some(5));

        $this->assertAnswer('escape', self::THEMES, $this->show(self::TOKEN, self::THEMES));
    }

    public function test_a_lost_agent_leaves_the_waiting_terminal_to_a_person_and_a_new_showing_asks_again(): void
    {
        $this->startedClaudeChat();

        Queue::fake([NavigateMenu::class]);

        $this->show(self::TOKEN, self::THEMES);

        $this->travel(4)->minutes();

        $this->assertAnswer('person', self::THEMES, $this->waitFor(self::THEMES));
        $this->assertAnswer('wait', self::THEMES, $this->show(self::TOKEN, self::THEMES));

        Queue::assertPushedTimes(NavigateMenu::class, 2);
    }

    public function test_a_sign_that_names_no_menu_gets_no_answer_about_one(): void
    {
        $this->startedClaudeChat();

        $this->signOf(self::TOKEN)->assertHeaderMissing(MenuHeader::Choice->value);
        $this->signOf(self::TOKEN, body: 'no menu')->assertHeaderMissing(MenuHeader::Choice->value);
    }

    /**
     * The sign of the waiter beside the driver, which waits for an answer to the menu.
     */
    private function waitFor(string $menu): TestResponse
    {
        return $this->signOf(self::TOKEN, [MenuHeader::Waits->value => self::screenOf($menu)->name]);
    }

    /**
     * The sign that says what became of the menu after the keys.
     */
    private function finish(string $menu, string $result): void
    {
        $this->signOf(self::TOKEN, [MenuHeader::Result->value => self::screenOf($menu)->name.' '.$result]);
    }
}
