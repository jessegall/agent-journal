<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Language;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Scripts\Language\Lexing\ScriptLexer;
use Domain\Scripts\Language\Lexing\ScriptSource;
use Domain\Scripts\Language\Lexing\ScriptToken;

#[Tests(ScriptLexer::class)]
final class ScriptLexerTest extends EngineTestCase
{
    public function test_each_word_text_symbol_and_line_break_is_a_token(): void
    {
        $tokens = $this->tokensOf("IF hook.tool >= \"a,(b\" AND (1.5 < true)\nEND");

        $this->assertSame([
            [
                'Name',
                'IF',
            ],
            [
                'Name',
                'hook.tool',
            ],
            [
                'Symbol',
                '>=',
            ],
            [
                'Text',
                '"a,(b"',
            ],
            [
                'Name',
                'AND',
            ],
            [
                'Symbol',
                '(',
            ],
            [
                'Word',
                '1.5',
            ],
            [
                'Symbol',
                '<',
            ],
            [
                'Word',
                'true',
            ],
            [
                'Symbol',
                ')',
            ],
            [
                'LineBreak',
                "\n",
            ],
            [
                'Name',
                'END',
            ],
        ], $tokens);
    }

    public function test_a_position_behind_an_emoji_is_counted_in_characters(): void
    {
        $source = new ScriptSource("ON Journal.Agents.Hooks.StopRequested AS hook\n  SEND \"👍 é\" hook.tool");
        $tokens = new ScriptLexer()->lex($source);
        $text = $source->positionOf($tokens[6]->span());
        $field = $source->positionOf($tokens[7]->span());

        $this->assertSame([2, 8, 5], [$text->line, $text->column, $text->length]);
        $this->assertSame([2, 14, 9], [$field->line, $field->column, $field->length]);
    }

    public function test_a_text_ends_at_the_end_of_its_line_also_behind_a_backslash(): void
    {
        $this->assertSame(['UnclosedText', '"open'], $this->tokensOf("\"open\nEND")[0]);
        $this->assertSame(['UnclosedText', '"open\\'], $this->tokensOf("\"open\\\nEND")[0]);
        $this->assertSame([['Text', '"a\\"b"']], $this->tokensOf('"a\\"b"'));
    }

    public function test_a_number_sign_starts_a_comment_only_at_the_start_of_a_line(): void
    {
        $this->assertSame(['Comment', '#Note'], $this->tokensOf("  #Note\nEND")[0]);
        $this->assertSame([['Name', 'END'], ['Word', '#Note']], $this->tokensOf('END #Note'));
    }

    public function test_an_empty_script_has_no_tokens_and_windows_line_ends_read_as_others(): void
    {
        $this->assertSame([], $this->tokensOf("  \t "));
        $this->assertSame([['Name', 'END'], ['LineBreak', "\n"]], $this->tokensOf("END\r\n"));
    }

    public function test_a_character_that_means_nothing_is_a_single_token(): void
    {
        $this->assertSame([['Name', 'a'], ['Unreadable', '!'], ['Name', 'b']], $this->tokensOf('a ! b'));
    }

    /**
     * The type and the text of each token.
     *
     * @param  string  $text
     * @return list<array{string, string}>
     */
    private function tokensOf(string $text): array
    {
        $tokens = new ScriptLexer()->lex(new ScriptSource($text));

        return array_map(static fn (ScriptToken $token): array => [
            $token->type->name,
            $token->text,
        ], $tokens);
    }
}
