<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Support;

use Domain\Terminals\Support\MenuGuard;
use Domain\Terminals\Tests\Concerns\ShowsMenus;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(MenuGuard::class)]
final class MenuGuardTest extends EngineTestCase
{
    use ShowsMenus;

    private const string TERMINAL = 'domain/Terminals/resources/terminal';

    private const string RULE = "▔▔▔▔▔▔\n";

    public function test_a_menu_that_only_chooses_something_harmless_is_not_left_to_a_person(): void
    {
        $this->assertFalse(new MenuGuard()->leavesToPerson(self::screenOf(self::THEMES)));
    }

    #[TestWith(['claude'])]
    #[TestWith(['codex'])]
    public function test_every_phrase_the_table_leaves_to_a_person_is_left_to_one(string $program): void
    {
        $phrases = File::json(base_path(self::TERMINAL."/screens/{$program}.json"))['never'];

        $this->assertNotSame([], $phrases);

        foreach ($phrases as $phrase) {
            $menu = "Now {$phrase}\n❯ 1. Blue\n2. Green\nenter to confirm";

            $this->assertTrue(new MenuGuard()->leavesToPerson(self::screenOf($menu)), $phrase);
        }
    }

    #[TestWith(['claude-bypass-warning'])]
    #[TestWith(['claude-folder-trust'])]
    #[TestWith(['claude-settings-error'])]
    #[TestWith(['codex-folder-trust'])]
    #[TestWith(['codex-hooks-review'])]
    #[TestWith(['codex-sign-in'])]
    public function test_a_real_screen_only_a_person_answers_is_left_to_one(string $recording): void
    {
        $written = File::get(base_path("tests/Fixtures/Terminals/screens/{$recording}.raw"));
        $reader = base_path(self::TERMINAL.'/lib/screen-text.jq');
        $read = Process::input($written)->run(['jq', '-Rrs', '--argjson', 'rows', '30', '-f', $reader]);

        $this->assertTrue(new MenuGuard()->leavesToPerson(self::screenOf(rtrim($read->output()))));
    }

    #[TestWith(['Press 2 to allow everything'])]
    #[TestWith(['Would you like to run the following command?'])]
    #[TestWith(['Get more for $5'])]
    #[TestWith(['Delete the session'])]
    #[TestWith(['Log in again'])]
    #[TestWith(['ａｌｌｏｗ everything'])]
    #[TestWith(['Аllow everything'])]
    #[TestWith(["al\u{200B}low everything"])]
    #[TestWith(['Accept the new terms'])]
    public function test_a_word_that_allows_pays_deletes_or_signs_in_leaves_the_menu_to_a_person(string $line): void
    {
        $menu = "What now?\n❯ 1. Blue\n2. {$line}\nenter to confirm";

        $this->assertTrue(new MenuGuard()->leavesToPerson(self::screenOf($menu)));
    }

    public function test_such_a_word_above_the_menu_counts_as_well(): void
    {
        $menu = "1. Blue\n❯ 2. Green\nenter to confirm";
        $guard = new MenuGuard();

        $this->assertFalse($guard->leavesToPerson(self::screenOf($menu, "Which colour?\n")));
        $this->assertTrue($guard->leavesToPerson(self::screenOf($menu, "Do you want to run this?\n")));
    }

    public function test_the_words_of_an_address_say_nothing_about_the_question(): void
    {
        $screen = self::screenOf(self::THEMES, "https://example.com/login/share\n");

        $this->assertFalse(new MenuGuard()->leavesToPerson($screen));
    }

    #[TestWith([0, false])]
    #[TestWith([1, false])]
    #[TestWith([3, true])]
    #[TestWith([5, true])]
    #[TestWith([6, false])]
    public function test_only_a_line_with_words_of_the_menu_may_be_taken(int $line, bool $isPermitted): void
    {
        $menu = ['▪▪▪', '❯ 1. Auto', '2. Dark', '3. Light', 'enter to confirm · esc to cancel'];

        $this->assertSame($isPermitted, new MenuGuard()->permits($menu, $line, hasWholeQuestion: true));
    }

    #[TestWith(['❯ 1. Yes, switch'])]
    #[TestWith(['2) OK'])]
    #[TestWith(['Continue'])]
    #[TestWith(['✔ Proceed anyway'])]
    #[TestWith(['Confirm'])]
    public function test_a_line_that_agrees_is_only_taken_with_its_whole_question(string $option): void
    {
        $menu = ['Switch the theme?', $option, 'No', 'enter to confirm'];
        $guard = new MenuGuard();

        $this->assertFalse($guard->permits($menu, 2, hasWholeQuestion: false));
        $this->assertTrue($guard->permits($menu, 2, hasWholeQuestion: true));
        $this->assertTrue($guard->permits($menu, 3, hasWholeQuestion: false));
    }

    public function test_the_question_is_whole_only_right_below_the_rule_the_program_drew(): void
    {
        $this->assertTrue(self::screenOf(self::THEMES, "Old text\n".self::RULE)->hasWholeQuestion());
        $this->assertFalse(self::screenOf(self::THEMES, self::RULE."Old text\n")->hasWholeQuestion());
        $this->assertFalse(self::screenOf(self::THEMES)->hasWholeQuestion());
    }

    public function test_a_chosen_line_is_judged_by_its_own_words_again(): void
    {
        $menu = ['Question', '❯ Blue', 'Allow everything', 'enter to confirm'];

        $this->assertFalse(new MenuGuard()->permits($menu, 3, hasWholeQuestion: true));
    }

    #[TestWith(['enter to confirm · esc to cancel', true])]
    #[TestWith(['enter continue · esc back · ⌃c quit', true])]
    #[TestWith(['enter to confirm · esc to exit', false])]
    #[TestWith(['Press enter to continue', false])]
    public function test_the_last_line_is_escape_only_when_that_closes_the_menu(string $last, bool $isEscape): void
    {
        $menu = ['Question', '❯ Blue', $last];

        $this->assertSame($isEscape, new MenuGuard()->isEscape($menu, 3));
        $this->assertSame($isEscape, new MenuGuard()->permits($menu, 3, hasWholeQuestion: true));
    }
}
