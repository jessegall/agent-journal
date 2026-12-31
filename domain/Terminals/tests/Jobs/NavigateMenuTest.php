<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Jobs;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Terminals\Enums\TerminalMenuState;
use Domain\Terminals\Jobs\NavigateMenu;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Models\TerminalMenu;
use Domain\Terminals\Tests\Concerns\ShowsMenus;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(NavigateMenu::class)]
final class NavigateMenuTest extends EngineTestCase
{
    use ShowsMenus;
    use StartsTerminalChats;

    private const string TOKEN = 'a-terminal-token';

    public function test_the_agent_gets_only_the_menu_with_its_keys_masked_on_an_account_of_the_chats_user(): void
    {
        $key = 'sk-'.str_repeat('a1', 12);
        $menu = str_replace('Light', "Light {$key}", self::THEMES);
        $agent = $this->navigatorSays(new Some(3));

        $this->startedClaudeChat();
        $this->show(self::TOKEN, $menu, "What the user said before\n");

        $prompt = $agent->prompts[0];

        $this->assertStringContainsString('"3":"2. Dark"', $prompt);
        $this->assertStringNotContainsString('What the user said before', $prompt);
        $this->assertStringNotContainsString($key, $prompt);
        $this->assertStringNotContainsString($key, implode("\n", TerminalMenu::query()->sole()->lines));
        $this->assertSame([TerminalChat::query()->sole()->owner_id], $agent->userIds);
    }

    #[TestWith([0])]
    #[TestWith([9])]
    public function test_a_person_answers_when_the_agent_says_so_or_names_a_line_that_is_not_there(int $line): void
    {
        $this->assertAnswer('person', self::THEMES, $this->shownWith(new Some($line)));

        $this->assertSame(TerminalMenuState::Person, TerminalMenu::query()->sole()->state);
    }

    public function test_an_agreeing_line_without_its_whole_question_is_left_to_a_person(): void
    {
        $menu = "❯ 1. Yes\n2. No\nenter to confirm";

        $this->assertAnswer('person', $menu, $this->shownWith(new Some(1), $menu));
    }

    public function test_an_agreeing_line_below_its_whole_question_is_taken(): void
    {
        $menu = "Switch to the dark theme?\n❯ 1. Yes\n2. No\nenter to confirm";

        $this->assertAnswer('2', $menu, $this->shownWith(new Some(2), $menu, "▔▔▔▔▔▔\n"));
    }

    /**
     * Without an account, or with an answer of another shape, nothing is kept, so a later showing can ask again.
     *
     * @param  int|null  $line
     */
    #[TestWith([null])]
    #[TestWith([21])]
    public function test_no_answer_leaves_the_menu_to_a_person_for_now(int|null $line): void
    {
        $answer = $line === null ? new None() : new Some($line);

        $this->assertAnswer('person', self::THEMES, $this->shownWith($answer));
        $this->assertSame(0, TerminalMenu::query()->count());

        $this->navigatorSays(new Some(3));

        $this->assertAnswer('3', self::THEMES, $this->show(self::TOKEN, self::THEMES));
    }

    /**
     * What a terminal gets that shows the menu while the agent names the line.
     *
     * @param  Option<int>  $line
     * @param  string  $menu
     * @param  string  $above
     */
    private function shownWith(Option $line, string $menu = self::THEMES, string $above = ''): TestResponse
    {
        $this->navigatorSays($line);
        $this->startedClaudeChat();

        return $this->show(self::TOKEN, $menu, $above);
    }
}
