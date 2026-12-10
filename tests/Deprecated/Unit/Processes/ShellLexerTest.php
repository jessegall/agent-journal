<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Processes;

use App\Deprecated\Bus\Pipelines\Support\PipelineRunner;
use App\Deprecated\Processes\Enums\ShellDialect;
use App\Deprecated\Processes\Grammar\Syntax\LexedLine;
use App\Deprecated\Processes\Grammar\Syntax\LexerScan;
use App\Deprecated\Processes\Grammar\Syntax\ShellLexer;
use App\Deprecated\Processes\Grammar\Syntax\Token;
use App\Deprecated\Shell\Enums\AnalysisLimit;
use App\Deprecated\Shell\Enums\ParseOutcome;
use App\Deprecated\Shell\Enums\RedirectType;
use App\Deprecated\Shell\Enums\TokenType;
use App\Deprecated\Shell\Enums\WordSegmentType;
use App\Engine\Reflection\CachedReflectorFactory;
use Tests\Deprecated\TestCase;

/**
 * The shell lexer keeps quoting, comments and here-documents, and never runs anything.
 */
final class ShellLexerTest extends TestCase
{
    private const string DOUBLE_QUOTED = 'a > b; c';

    private const string SINGLE_QUOTED = 'd && e';

    private const string SUBSTITUTION_BODY = "\$(rm a)\n";

    private ShellLexer $lexer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->lexer = new ShellLexer(new LexerScan(new PipelineRunner(new CachedReflectorFactory(), [])));
    }

    public function test_a_quoted_separator_stays_inside_one_word(): void
    {
        $line = $this->lex('echo "'.self::DOUBLE_QUOTED.'" \''.self::SINGLE_QUOTED.'\'');

        $this->assertSame([TokenType::Word, TokenType::Word, TokenType::Word], $this->types($line));
        $this->assertSame(self::DOUBLE_QUOTED, $line->tokens[1]->word?->literal());
        $this->assertSame(self::SINGLE_QUOTED, $line->tokens[2]->word?->literal());
    }

    public function test_operators_and_redirects_are_tokens_alone(): void
    {
        $line = $this->lex('git log | grep fix && wc -l > out.log 2>&1; true');

        $actual = $this->types($line);
        $this->assertSame(
            [
                TokenType::Word,
                TokenType::Word,
                TokenType::Pipe,
                TokenType::Word,
                TokenType::Word,
                TokenType::AndIf,
                TokenType::Word,
                TokenType::Word,
                TokenType::Redirect,
                TokenType::Word,
                TokenType::Redirect,
                TokenType::Word,
                TokenType::Semicolon,
                TokenType::Word,
            ],
            $actual,
        );
        $this->assertSame(RedirectType::Output, $line->tokens[8]->redirect);
        $this->assertSame(2, $line->tokens[10]->descriptor);
        $this->assertSame(RedirectType::DuplicateOutput, $line->tokens[10]->redirect);
    }

    public function test_an_escaped_dollar_is_literal_and_an_unquoted_one_expands(): void
    {
        $line = $this->lex('echo \$HOME $HOME');

        $this->assertSame('$HOME', $line->tokens[1]->word?->literal());
        $this->assertNull($line->tokens[2]->word?->literal());
    }

    public function test_single_quotes_hold_no_substitution(): void
    {
        $line = $this->lex("echo '\$(rm a)'");

        $actual = array_map(fn ($segment) => $segment->type, $line->tokens[1]->word->segments ?? []);
        $this->assertSame(
            [WordSegmentType::SingleQuoted],
            $actual,
        );
    }

    public function test_an_empty_quoted_argument_survives(): void
    {
        $line = $this->lex('echo "" \'\'');

        $this->assertSame('', $line->tokens[1]->word?->literal());
        $this->assertSame('', $line->tokens[2]->word?->literal());
    }

    public function test_a_comment_starts_only_where_a_word_could(): void
    {
        $line = $this->lex('echo a#b # note');

        $this->assertSame([TokenType::Word, TokenType::Word, TokenType::Comment], $this->types($line));
        $this->assertSame('a#b', $line->tokens[1]->word?->literal());
    }

    public function test_a_quoted_here_document_exposes_no_substitution(): void
    {
        $line = $this->lex(<<<'TEXT'
        cat <<'EOF'
        $(rm a)
        EOF
        TEXT);
        $body = $this->bodyOf($line);

        $this->assertTrue($body->hereDocument?->isQuoted);
        $this->assertNull($body->word);
        $actual = $body->range->slice(<<<'TEXT'
        cat <<'EOF'
        $(rm a)
        EOF
        TEXT);
        $this->assertSame(self::SUBSTITUTION_BODY, $actual);
    }

    public function test_an_unquoted_here_document_exposes_its_substitution(): void
    {
        $line = $this->lex(<<<'TEXT'
        cat <<EOF
        hello $(rm a)
        EOF
        TEXT);
        $body = $this->bodyOf($line);

        $this->assertFalse($body->hereDocument?->isQuoted);
        $words = array_map(fn ($segment) => explode(' ', $segment->text), $body->word->segments ?? []);

        $this->assertSame([['rm', 'a']], $words);
    }

    public function test_a_tab_stripping_here_document_ends_at_an_indented_delimiter(): void
    {
        $line = $this->lex(<<<TEXT
        cat <<-EOF
        \thello
        \tEOF
        echo after
        TEXT);

        $this->assertTrue($this->bodyOf($line)->hereDocument?->stripsTabs);
        $this->assertSame(ParseOutcome::Complete, $line->outcome);
    }

    public function test_an_unfinished_quote_is_invalid_with_its_position(): void
    {
        $line = $this->lex('echo "unclosed');

        $this->assertSame(ParseOutcome::Invalid, $line->outcome);
        $this->assertSame(5, $line->diagnostic?->position);
    }

    public function test_an_unfinished_here_document_is_invalid(): void
    {
        $this->assertSame(ParseOutcome::Invalid, $this->lex("cat <<EOF\nhello")->outcome);
    }

    public function test_the_scan_keeps_token_order_through_a_continuation_comment_and_here_document(): void
    {
        $source = " \t\\\necho # note\ncat <<EOF\nbody\nEOF\nnext";
        $line = $this->lex($source);

        $this->assertSame(ParseOutcome::Complete, $line->outcome);
        $expected = ['echo', implode(' ', ['#', 'note']), "\n", 'cat', '<<', 'EOF', "\n", "body\n", 'next'];
        $actual = array_map(fn (Token $token) => $token->range->slice($source), $line->tokens);
        $this->assertSame(
            $expected,
            $actual,
        );
        $this->assertSame(TokenType::HereDocumentBody, $line->tokens[7]->type);
        $this->assertSame(['again'], array_map(
            fn (Token $token) => $token->range->slice('again'),
            $this->lex('again')->tokens,
        ));
    }

    public function test_end_of_source_validations_the_body_waiting_without_a_newline(): void
    {
        $line = $this->lex('cat <<EOF');

        $this->assertSame(ParseOutcome::Invalid, $line->outcome);
        $this->assertSame(4, $line->diagnostic?->position);
    }

    public function test_process_substitution_belongs_to_bash_and_zsh_only(): void
    {
        $bash = $this->lex('diff <(git show HEAD:a) b');
        $sh = $this->lexer->lex('diff <(git show HEAD:a) b', ShellDialect::Sh);

        $this->assertSame(WordSegmentType::Expansion, $bash->tokens[1]->word->segments[0]->type ?? null);
        $this->assertSame(TokenType::Redirect, $sh->tokens[1]->type);
    }

    public function test_a_line_past_the_size_limit_is_refused_whole(): void
    {
        $line = $this->lex(str_repeat('a', AnalysisLimit::SourceBytes->value + 1));

        $this->assertSame(ParseOutcome::LimitExceeded, $line->outcome);
        $this->assertSame([], $line->tokens);
    }

    private function lex(string $source): LexedLine
    {
        return $this->lexer->lex($source, ShellDialect::Bash);
    }

    /**
     * @return list<TokenType>
     */
    private function types(LexedLine $line): array
    {
        return array_map(fn (Token $token) => $token->type, $line->tokens);
    }

    private function bodyOf(LexedLine $line): Token
    {
        foreach ($line->tokens as $token) {
            if ($token->type === TokenType::HereDocumentBody) {
                return $token;
            }
        }

        $this->fail('The line has no here-document body.');
    }
}
