<?php

declare(strict_types=1);

namespace Tests\Engine\ShellParsing;

use App\Engine\Parsing\Token;
use App\Engine\Shell\Parsing\Dto\ArgumentValue;
use App\Engine\Shell\Parsing\Enums\ArgumentValueType;
use App\Engine\Shell\Parsing\Enums\LineOutcome;
use App\Engine\Shell\Parsing\Enums\Operator;
use App\Engine\Shell\Parsing\Enums\RedirectType;
use App\Engine\Shell\Parsing\Enums\ShellDialect;
use App\Engine\Shell\Parsing\Enums\ShellLimit;
use App\Engine\Shell\Parsing\Exceptions\LineRefused;
use App\Engine\Shell\Parsing\Lexing\Dto\LexedSource;
use App\Engine\Shell\Parsing\Lexing\ShellLexer;
use App\Engine\Shell\Parsing\Lexing\Tokens\ArgumentToken;
use App\Engine\Shell\Parsing\Lexing\Tokens\CommentToken;
use App\Engine\Shell\Parsing\Lexing\Tokens\HereDocumentBodyToken;
use App\Engine\Shell\Parsing\Lexing\Tokens\OperatorToken;
use App\Engine\Shell\Parsing\Lexing\Tokens\RedirectToken;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;

#[EngineTest(ShellLexer::class)]
final class ShellLexerTest extends EngineTestCase
{
    /**
     * The double quoted.
     */
    private const string DOUBLE_QUOTED = 'a > b; c';

    /**
     * The single quoted.
     */
    private const string SINGLE_QUOTED = 'd && e';

    /**
     * The substitution line.
     */
    private const string SUBSTITUTION_LINE = "\$(rm a)\n";

    /**
     * The comment.
     */
    private const string COMMENT = '# note';

    public function test_a_quoted_separator_stays_inside_one_argument(): void
    {
        $lexed = $this->lex('echo "'.self::DOUBLE_QUOTED.'" \''.self::SINGLE_QUOTED.'\'');

        $this->assertSame([ArgumentToken::class, ArgumentToken::class, ArgumentToken::class], $this->classesOf($lexed));
        $this->assertSame(self::DOUBLE_QUOTED, $this->literalAt($lexed, 1));
        $this->assertSame(self::SINGLE_QUOTED, $this->literalAt($lexed, 2));
    }

    public function test_operators_and_redirects_are_separate_tokens(): void
    {
        $lexed = $this->lex('git log | grep fix && wc -l > out.log 2>&1; true');

        $this->assertSame(
            [
                ArgumentToken::class,
                ArgumentToken::class,
                OperatorToken::class,
                ArgumentToken::class,
                ArgumentToken::class,
                OperatorToken::class,
                ArgumentToken::class,
                ArgumentToken::class,
                RedirectToken::class,
                ArgumentToken::class,
                RedirectToken::class,
                ArgumentToken::class,
                OperatorToken::class,
                ArgumentToken::class,
            ],
            $this->classesOf($lexed),
        );

        $this->assertSame(Operator::Pipe, $lexed->tokens[2]->operator);
        $this->assertSame(Operator::AndIf, $lexed->tokens[5]->operator);
        $this->assertSame(RedirectType::Output, $lexed->tokens[8]->type);
        $this->assertSame(2, $lexed->tokens[10]->descriptor->get());
        $this->assertSame(RedirectType::DuplicateOutput, $lexed->tokens[10]->type);
    }

    public function test_an_escaped_dollar_is_literal_and_an_unquoted_one_expands(): void
    {
        $lexed = $this->lex('echo \$HOME $HOME');

        $this->assertSame('$HOME', $this->literalAt($lexed, 1));
        $this->assertTrue($lexed->tokens[2]->argument->literal()->isEmpty());
    }

    public function test_single_quotes_hold_no_substitution(): void
    {
        $lexed = $this->lex("echo '\$(rm a)'");

        $this->assertSame([ArgumentValueType::SingleQuoted], $this->valueTypesAt($lexed, 1));
        $this->assertSame([], $lexed->tokens[1]->argument->substitutions());
    }

    public function test_an_empty_quoted_argument_survives(): void
    {
        $lexed = $this->lex('echo "" \'\'');

        $this->assertSame('', $this->literalAt($lexed, 1));
        $this->assertSame('', $this->literalAt($lexed, 2));
    }

    public function test_a_comment_starts_only_where_an_argument_could(): void
    {
        $lexed = $this->lex('echo a#b '.self::COMMENT);

        $this->assertSame([ArgumentToken::class, ArgumentToken::class, CommentToken::class], $this->classesOf($lexed));
        $this->assertSame('a#b', $this->literalAt($lexed, 1));
    }

    public function test_a_quoted_here_document_exposes_no_substitution(): void
    {
        $source = "cat <<'EOF'\n".self::SUBSTITUTION_LINE.'EOF';
        $body = $this->bodyOf($this->lex($source));

        $this->assertTrue($body->hereDocument->isQuoted);
        $this->assertTrue($body->hereDocument->bodyArgument->isEmpty());
        $this->assertSame(self::SUBSTITUTION_LINE, $body->span()->slice($source));
    }

    public function test_an_unquoted_here_document_exposes_its_substitution(): void
    {
        $body = $this->bodyOf($this->lex("cat <<EOF\nhello \$(rm a)\nEOF"));
        $substitutions = $body->hereDocument->bodyArgument->get()->substitutions();

        $this->assertFalse($body->hereDocument->isQuoted);
        $this->assertCount(1, $substitutions);
        $this->assertSame(['rm', 'a'], $this->literalsOf($substitutions[0]));
    }

    public function test_a_tab_stripping_here_document_ends_at_an_indented_delimiter(): void
    {
        $lexed = $this->lex("cat <<-EOF\n\thello\n\tEOF\necho after");

        $this->assertTrue($this->bodyOf($lexed)->hereDocument->stripsTabs);
        $this->assertSame('after', $this->literalAt($lexed, count($lexed->tokens) - 1));
    }

    public function test_the_redirect_of_a_here_document_carries_its_body(): void
    {
        $lexed = $this->lex("cat <<EOF\nbody\nEOF");

        $this->assertTrue($lexed->tokens[1]->hereDocument->get()->body->isDefined());
    }

    public function test_an_unfinished_quote_is_refused_where_it_opens(): void
    {
        $refusal = $this->refusalOf('echo "unclosed');

        $this->assertSame(LineOutcome::Invalid, $refusal->outcome);
        $this->assertSame(5, $refusal->position);
    }

    public function test_an_unfinished_here_document_is_refused(): void
    {
        $this->assertSame(LineOutcome::Invalid, $this->refusalOf("cat <<EOF\nhello")->outcome);
    }

    public function test_a_here_document_with_no_body_is_refused_at_its_redirect(): void
    {
        $this->assertSame(4, $this->refusalOf('cat <<EOF')->position);
    }

    public function test_the_tokens_keep_their_order_through_a_continuation_a_comment_and_a_here_document(): void
    {
        $source = " \t\\\necho ".self::COMMENT."\ncat <<EOF\nbody\nEOF\nnext";
        $lexed = $this->lex($source);
        $slices = array_map($this->sliceOf($source), $lexed->tokens);

        $this->assertSame(['echo', self::COMMENT, "\n", 'cat', '<<', 'EOF', "\n", "body\n", 'next'], $slices);
        $this->assertInstanceOf(HereDocumentBodyToken::class, $lexed->tokens[7]);
    }

    public function test_a_process_substitution_belongs_to_bash_and_zsh_only(): void
    {
        $line = 'diff <(git show HEAD:a) b';
        $bash = $this->lex($line);
        $sh = $this->app->make(ShellLexer::class)->lex($line, ShellDialect::Sh);

        $this->assertSame([ArgumentValueType::ProcessSubstitution], $this->valueTypesAt($bash, 1));
        $this->assertInstanceOf(RedirectToken::class, $sh->tokens[1]);
    }

    public function test_a_line_past_the_size_limit_is_refused_whole(): void
    {
        $line = str_repeat('a', ShellLimit::SourceBytes->value + 1);

        $this->assertSame(LineOutcome::LimitExceeded, $this->refusalOf($line)->outcome);
    }

    /**
     * The tokens of a bash line.
     */
    private function lex(string $line): LexedSource
    {
        return $this->app->make(ShellLexer::class)->lex($line, ShellDialect::Bash);
    }

    /**
     * The refusal lexing a bash line raises.
     */
    private function refusalOf(string $line): LineRefused
    {
        try {
            $this->lex($line);
        } catch (LineRefused $refused) {
            return $refused;
        }

        $this->fail('The line was not refused.');
    }

    /**
     * The class of each token.
     *
     * @param  LexedSource  $lexed
     * @return list<class-string<Token>>
     */
    private function classesOf(LexedSource $lexed): array
    {
        return array_map(get_class(...), $lexed->tokens);
    }

    /**
     * The text the argument at the index stands for.
     */
    private function literalAt(LexedSource $lexed, int $index): string
    {
        return $lexed->tokens[$index]->argument->literal()->get();
    }

    /**
     * The types of the values of the argument at the index.
     *
     * @param  LexedSource  $lexed
     * @param  int  $index
     * @return list<ArgumentValueType>
     */
    private function valueTypesAt(LexedSource $lexed, int $index): array
    {
        return array_map($this->typeOf(...), $lexed->tokens[$index]->argument->values);
    }

    /**
     * The type of a value.
     */
    private function typeOf(ArgumentValue $value): ArgumentValueType
    {
        return $value->type;
    }

    /**
     * The literal of every argument a substitution runs.
     *
     * @param  ArgumentValue  $substitution
     * @return list<string>
     */
    private function literalsOf(ArgumentValue $substitution): array
    {
        $arguments = array_filter($substitution->tokens, $this->isArgument(...));

        return array_values(array_map($this->literalOf(...), $arguments));
    }

    /**
     * Whether the token is an argument.
     */
    private function isArgument(Token $token): bool
    {
        return $token instanceof ArgumentToken;
    }

    /**
     * The text an argument token stands for.
     */
    private function literalOf(ArgumentToken $token): string
    {
        return $token->argument->literal()->get();
    }

    /**
     * Gives the text of the line a token covers.
     *
     * @param  string  $source
     * @return callable(Token): string
     */
    private function sliceOf(string $source): callable
    {
        return fn (Token $token) => $token->span()->slice($source);
    }

    /**
     * The first here document body of the line.
     */
    private function bodyOf(LexedSource $lexed): HereDocumentBodyToken
    {
        foreach ($lexed->tokens as $token) {
            if ($token instanceof HereDocumentBodyToken) {
                return $token;
            }
        }

        $this->fail('The line has no here document body.');
    }
}
