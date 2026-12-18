<?php

declare(strict_types=1);

namespace App\Engine\Shell\Parsing\Grammar;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Parsing\Token;
use App\Engine\Parsing\TokenCursor;
use App\Engine\Shell\Parsing\Dto\Argument;
use App\Engine\Shell\Parsing\Dto\ArgumentValue;
use App\Engine\Shell\Parsing\Dto\Redirect;
use App\Engine\Shell\Parsing\Enums\Join;
use App\Engine\Shell\Parsing\Enums\Operator;
use App\Engine\Shell\Parsing\Enums\ShellLimit;
use App\Engine\Shell\Parsing\Enums\UnsupportedConstructType;
use App\Engine\Shell\Parsing\Exceptions\LineRefused;
use App\Engine\Shell\Parsing\Grammar\Nodes\CommandListNode;
use App\Engine\Shell\Parsing\Grammar\Nodes\Node;
use App\Engine\Shell\Parsing\Grammar\Nodes\NodeSequence;
use App\Engine\Shell\Parsing\Lexing\Dto\LexedSource;
use App\Engine\Shell\Parsing\Lexing\Tokens\ArgumentToken;
use App\Engine\Shell\Parsing\Lexing\Tokens\ArithmeticCommandToken;
use App\Engine\Shell\Parsing\Lexing\Tokens\OperatorToken;
use App\Engine\Shell\Parsing\Lexing\Tokens\RedirectToken;
use Override;

/**
 * The one object a parse travels with: the tokens, the cursor and the nesting depth, the grammar rules reached through
 * the parser, and the checks the rules make on what comes next. Comments and here document bodies are left out.
 *
 * @extends TokenCursor<Token>
 */
final class ParseCursor extends TokenCursor
{
    /**
     * The keywords after which a command starts.
     */
    private const array COMMAND_STARTERS = [
        'do',
        'then',
        'else',
        'elif',
        '!',
        '{',
        '}',
    ];

    /**
     * The keywords that close a loop, a conditional or a case.
     */
    private const array CLOSERS = [
        'done',
        'fi',
        'esac',
    ];

    /**
     * @param  ShellParser  $parser
     * @param  list<Token>  $tokens
     * @param  int  $end
     * @param  int  $depth
     */
    private function __construct(
        private readonly ShellParser $parser,
        array $tokens,
        int $end,
        private int $depth,
    ) {
        parent::__construct($tokens, $end);
    }

    /**
     * The cursor at the start of a whole lexed line.
     */
    public static function of(LexedSource $lexed, ShellParser $parser): self
    {
        $length = strlen($lexed->source);

        return new self($parser, $lexed->tokens, $length, 0);
    }

    // ----------[ Grammar ]----------

    /**
     * The command list at the cursor.
     */
    public function commandList(): CommandListNode
    {
        return $this->parser->commandList($this);
    }

    /**
     * The command list at the cursor, refusing the line when it holds no command.
     */
    public function nonEmptyCommandList(): CommandListNode
    {
        $list = $this->commandList();

        if ($list->isEmpty()) {
            $this->refuse(__('core.engine.shell.parsing.grammar.parse_cursor.non_empty_command_list.refuse'));
        }

        return $list;
    }

    /**
     * The and-or chain at the cursor.
     */
    public function andOr(): Node
    {
        return $this->parser->andOr($this);
    }

    /**
     * The pipeline at the cursor.
     */
    public function pipeline(): Node
    {
        return $this->parser->pipeline($this);
    }

    /**
     * The command at the cursor.
     */
    public function command(): Node
    {
        return $this->parser->command($this);
    }

    /**
     * The redirect at the cursor.
     */
    public function redirect(): Redirect
    {
        return $this->parser->redirect($this);
    }

    /**
     * The redirects at the cursor, such as those after a group's closing brace.
     *
     * @return list<Redirect>
     */
    public function redirects(): array
    {
        $redirects = [];

        while ($this->isAtRedirect()) {
            $redirects[] = $this->redirect();
        }

        return $redirects;
    }

    /**
     * Nodes read by the rule given and joined by these operators, with line breaks allowed after each operator.
     *
     * @param  callable(): Node  $readNode
     * @param  Operator  ...$operators
     * @return NodeSequence
     */
    public function joined(callable $readNode, Operator ...$operators): NodeSequence
    {
        $nodes = [$readNode()];
        $joins = [];

        while ($this->isAt(...$operators)) {
            $joins[] = $this->readJoin(...$operators);

            $nodes[] = $readNode();
        }

        $joins[] = Join::End;

        return NodeSequence::from(['nodes' => $nodes, 'joins' => $joins]);
    }

    /**
     * The command lists the substitutions of a simple command run, each read one level deeper.
     *
     * @param  SimpleCommandDraft  $draft
     * @return list<CommandListNode>
     */
    public function substitutionsOf(SimpleCommandDraft $draft): array
    {
        $lists = [];

        foreach ($draft->substitutions() as $substitution) {
            $lists[] = $this->substitution($substitution);
        }

        return $lists;
    }

    /**
     * The command list of a whole stream, refusing the line when tokens are left after it.
     */
    public function wholeCommandList(): CommandListNode
    {
        $list = $this->commandList();

        if (! $this->isAtEnd()) {
            $this->refuse(__('core.engine.shell.parsing.grammar.parse_cursor.whole_command_list.refuse'));
        }

        return $list;
    }

    // ----------[ Lookahead ]----------

    /**
     * Whether a command list ends at the cursor: at the end, or at a ), a ;; or a } that closes it.
     */
    public function isAtListEnd(): bool
    {
        $closes = $this->isAt(Operator::CloseParenthesis, Operator::CaseBreak) || $this->isAtKeyword('}');

        return $this->isAtEnd() || $closes;
    }

    /**
     * Whether a program alone is followed by (, which starts a function definition.
     */
    public function startsFunctionDefinition(SimpleCommandDraft $draft): bool
    {
        return $draft->hasOnlyProgram() && $this->isAt(Operator::OpenParenthesis);
    }

    /**
     * Refuses the line as unsupported when an assignment with nothing after its = is followed by (, an array.
     */
    public function refuseArrayAssignment(SimpleCommandDraft $draft): void
    {
        $startsArray = $draft->endsWithEmptyAssignment() && $this->isAt(Operator::OpenParenthesis);

        if ($startsArray) {
            $this->refuseAsUnsupported(
                __('core.engine.shell.parsing.grammar.parse_cursor.refuse_array_assignment.refuse_as_unsupported'),
            );
        }
    }

    /**
     * The construct the next token opens when it is an unsupported one, or none.
     *
     * @return Option<UnsupportedConstructType>
     */
    public function unsupportedConstruct(): Option
    {
        return $this->peek()->flatMap($this->constructOpenedBy(...));
    }

    /**
     * The construct a token opens: an arithmetic command, or what a keyword opens.
     *
     * @param  Token  $token
     * @return Option<UnsupportedConstructType>
     */
    public function constructOpenedBy(Token $token): Option
    {
        if ($token instanceof ArithmeticCommandToken) {
            return new Some(UnsupportedConstructType::ArithmeticCommand);
        }

        return $this->keywordOf($token)->flatMap(UnsupportedConstructType::openedBy(...));
    }

    /**
     * How a token changes the nesting of constructs: an opening keyword in command position one deeper, a
     * closing one one shallower.
     */
    public function nestingChangeOf(Token $token, Token $previous): int
    {
        if (! $this->isInCommandPosition($previous)) {
            return 0;
        }

        if ($this->isKeywordIn($token, self::CLOSERS)) {
            return -1;
        }

        if ($this->keywordOf($token)->flatMap(UnsupportedConstructType::openedBy(...))->isDefined()) {
            return 1;
        }

        return 0;
    }

    // ----------[ Tokens ]----------

    /**
     * Whether the next token is one of these operators.
     */
    public function isAt(Operator ...$operators): bool
    {
        return $this->isNext(
            static fn (Token $token): bool => $token instanceof OperatorToken && in_array(
                $token->operator,
                $operators,
                true,
            ),
        );
    }

    /**
     * Whether the next token is an unquoted argument that is one of these keywords.
     */
    public function isAtKeyword(string ...$keywords): bool
    {
        return $this->isNext($this->isKeywordIn(?, $keywords));
    }

    /**
     * Whether the next token is an argument.
     */
    public function isAtArgument(): bool
    {
        return $this->isNext(static fn (Token $token): bool => $token instanceof ArgumentToken);
    }

    /**
     * Whether the next token is a redirect.
     */
    public function isAtRedirect(): bool
    {
        return $this->isNext(static fn (Token $token): bool => $token instanceof RedirectToken);
    }

    /**
     * Reads the next token when it is one of these operators, and gives the join it stands for.
     *
     * @param  Operator  ...$operators
     * @return Option<Join>
     */
    public function acceptJoin(Operator ...$operators): Option
    {
        return $this->accept(...$operators)->map(self::joinOf(...));
    }

    /**
     * Reads the next token when it is one of these operators.
     *
     * @param  Operator  ...$operators
     * @return Option<OperatorToken>
     */
    public function accept(Operator ...$operators): Option
    {
        if (! $this->isAt(...$operators)) {
            return None::create();
        }

        /**
         * @var OperatorToken $token
         */
        $token = $this->next();

        return new Some($token);
    }

    /**
     * Reads the next token when it is an unquoted argument that is one of these keywords.
     *
     * @param  string  ...$keywords
     * @return Option<ArgumentToken>
     */
    public function acceptKeyword(string ...$keywords): Option
    {
        if (! $this->isAtKeyword(...$keywords)) {
            return None::create();
        }

        /**
         * @var ArgumentToken $token
         */
        $token = $this->next();

        return new Some($token);
    }

    /**
     * Reads the next token, refusing the line when it is not this operator.
     */
    public function expect(Operator $operator): OperatorToken
    {
        return $this->accept($operator)->getOrCall($this->refuseMissing(...));
    }

    /**
     * Reads the next token, refusing the line when it is not an unquoted argument that is this keyword.
     */
    public function expectKeyword(string $keyword): ArgumentToken
    {
        return $this->acceptKeyword($keyword)->getOrCall($this->refuseMissing(...));
    }

    /**
     * Reads the newlines at the cursor.
     */
    public function skipLineBreaks(): void
    {
        while ($this->isAt(Operator::Newline)) {
            $this->next();
        }
    }

    /**
     * Goes one level deeper, refusing the line past the depth limit.
     */
    public function enter(): void
    {
        $this->depth++;

        $this->assertWithinDepth($this->depth);
    }

    /**
     * Comes back up one level.
     */
    public function leave(): void
    {
        $this->depth--;
    }

    /**
     * Refuses the line as invalid at the next token.
     */
    #[Override]
    public function refuse(string $reason): never
    {
        throw LineRefused::invalid($this->position(), $reason);
    }

    /**
     * Refuses the line as unsupported at the next token.
     */
    public function refuseAsUnsupported(string $reason): never
    {
        throw LineRefused::unsupported($this->position(), $reason);
    }

    // ----------[ Internals ]----------

    /**
     * The command list a substitution runs, read from its own tokens one level deeper.
     */
    private function substitution(ArgumentValue $substitution): CommandListNode
    {
        $depth = $this->depth + 1;

        $this->assertWithinDepth($depth);

        return new self($this->parser, $substitution->tokens, $substitution->span->end, $depth)->wholeCommandList();
    }

    /**
     * Reads one of the operators and the line breaks after it, and gives the join it stands for.
     */
    private function readJoin(Operator ...$operators): Join
    {
        $join = $this->acceptJoin(...$operators)->get();

        $this->skipLineBreaks();

        return $join;
    }

    /**
     * Whether a command starts after this token: after an operator or a keyword that starts one.
     */
    private function isInCommandPosition(Token $previous): bool
    {
        return $previous instanceof OperatorToken || $this->isKeywordIn($previous, self::COMMAND_STARTERS);
    }

    /**
     * Whether a token is an unquoted argument that is one of these keywords.
     *
     * @param  Token  $token
     * @param  array<string>  $keywords
     * @return bool
     */
    private function isKeywordIn(Token $token, array $keywords): bool
    {
        $keyword = $this->keywordOf($token)
            ->filter(in_array(?, $keywords, true));

        return $keyword->isDefined();
    }

    /**
     * The text of a token when it is an unquoted argument, the form a keyword takes; none for any other token.
     *
     * @param  Token  $token
     * @return Option<string>
     */
    private function keywordOf(Token $token): Option
    {
        if (! $token instanceof ArgumentToken) {
            return None::create();
        }

        return $this->unquotedTextOf($token->argument);
    }

    /**
     * The text of an argument when it is unquoted; none for a quoted one, or one only known when the line runs.
     *
     * @param  Argument  $argument
     * @return Option<string>
     */
    private function unquotedTextOf(Argument $argument): Option
    {
        if ($argument->isQuoted()) {
            return None::create();
        }

        return $argument->literal();
    }

    /**
     * Refuses the line where a token it needs is missing.
     */
    private function refuseMissing(): never
    {
        $this->refuse(__('core.engine.shell.parsing.grammar.parse_cursor.refuse_missing.refuse'));
    }

    /**
     * Refuses the line when the depth passes the limit.
     */
    private function assertWithinDepth(int $depth): void
    {
        if (ShellLimit::Depth->isPassedBy($depth)) {
            throw LineRefused::pastLimit(ShellLimit::Depth, $this->position());
        }
    }

    /**
     * The join an operator stands for.
     */
    private static function joinOf(OperatorToken $operator): Join
    {
        return $operator->operator->join();
    }
}
