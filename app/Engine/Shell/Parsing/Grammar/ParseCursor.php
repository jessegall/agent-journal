<?php

declare(strict_types=1);

namespace App\Engine\Shell\Parsing\Grammar;

use App\Engine\Shell\Parsing\Dtos\Argument;
use App\Engine\Shell\Parsing\Dtos\ArgumentValue;
use App\Engine\Shell\Parsing\Dtos\Redirect;
use App\Engine\Shell\Parsing\Enums\Join;
use App\Engine\Shell\Parsing\Enums\Operator;
use App\Engine\Shell\Parsing\Enums\ShellLimit;
use App\Engine\Shell\Parsing\Enums\UnsupportedConstructType;
use App\Engine\Shell\Parsing\Exceptions\LineRefused;
use App\Engine\Shell\Parsing\Grammar\Nodes\CommandListNode;
use App\Engine\Shell\Parsing\Grammar\Nodes\Node;
use App\Engine\Shell\Parsing\Grammar\Nodes\NodeSequence;
use App\Engine\Shell\Parsing\Lexing\Dtos\LexedSource;
use App\Engine\Shell\Parsing\Lexing\Tokens\ArgumentToken;
use App\Engine\Shell\Parsing\Lexing\Tokens\ArithmeticCommandToken;
use App\Engine\Shell\Parsing\Lexing\Tokens\OperatorToken;
use App\Engine\Shell\Parsing\Lexing\Tokens\RedirectToken;
use App\Engine\Shell\Parsing\Lexing\Tokens\Token;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * The one object a parse travels with: the tokens, the cursor and the nesting depth, the grammar rules reached through
 * the parser, and the questions the rules ask about what comes next. Comments and here document bodies are left out.
 */
final class ParseCursor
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

    private int $index = 0;

    private int $lastEnd = 0;

    /**
     * @param  list<Token>  $tokens
     */
    private function __construct(
        private readonly ShellParser $parser,
        private readonly array $tokens,
        private readonly int $end,
        private int $depth,
    ) {}

    /**
     * The cursor at the start of a whole lexed line.
     */
    public static function of(LexedSource $lexed, ShellParser $parser): self
    {
        $length = strlen($lexed->source);
        $tokens = self::syntaxOf($lexed->tokens);

        return new self($parser, $tokens, $length, 0);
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
            $this->refuse('A command is missing here.');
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
            $this->refuse('The shell does not expect this here.');
        }

        return $list;
    }

    // ----------[ Questions ]----------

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
            $this->refuseAsUnsupported('An array assignment is not read.');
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
     * @return Option<UnsupportedConstructType>
     */
    public function constructOpenedBy(Token $token): Option
    {
        if ($token instanceof ArithmeticCommandToken) {
            return new Some(UnsupportedConstructType::ArithmeticCommand);
        }

        return UnsupportedConstructType::openedBy($this->keywordOf($token));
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

        $keyword = $this->keywordOf($token);

        if (in_array($keyword, self::CLOSERS, true)) {
            return -1;
        }

        if (UnsupportedConstructType::openedBy($keyword)->isDefined()) {
            return 1;
        }

        return 0;
    }

    // ----------[ Tokens ]----------

    /**
     * Whether every token is read.
     */
    public function isAtEnd(): bool
    {
        return $this->index >= count($this->tokens);
    }

    /**
     * The next token, or none at the end.
     *
     * @return Option<Token>
     */
    public function peek(): Option
    {
        return Option::fromValue($this->tokens[$this->index] ?? null);
    }

    /**
     * Whether the next token is one of these operators.
     */
    public function isAt(Operator ...$operators): bool
    {
        $token = $this->tokens[$this->index] ?? null;

        return $token instanceof OperatorToken && in_array($token->operator, $operators, true);
    }

    /**
     * Whether the next token is an unquoted argument that is one of these keywords.
     */
    public function isAtKeyword(string ...$keywords): bool
    {
        $token = $this->tokens[$this->index] ?? null;

        return $token instanceof ArgumentToken && in_array($this->keywordOf($token), $keywords, true);
    }

    /**
     * Whether the next token is an argument.
     */
    public function isAtArgument(): bool
    {
        return ($this->tokens[$this->index] ?? null) instanceof ArgumentToken;
    }

    /**
     * Whether the next token is a redirect.
     */
    public function isAtRedirect(): bool
    {
        return ($this->tokens[$this->index] ?? null) instanceof RedirectToken;
    }

    /**
     * Reads the next token when it is one of these operators, and gives the join it stands for.
     *
     * @return Option<Join>
     */
    public function acceptJoin(Operator ...$operators): Option
    {
        return $this->accept(...$operators)->map(self::joinOf(...));
    }

    /**
     * Reads the next token when it is one of these operators.
     *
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
     * Reads the next token, refusing the line at the end.
     */
    public function next(): Token
    {
        $token = $this->tokens[$this->index] ?? $this->refuse('The line ends where more is needed.');
        $this->index++;
        $this->lastEnd = $token->span()->end;

        return $token;
    }

    /**
     * The offset the last token read ends at.
     */
    public function lastEnd(): int
    {
        return $this->lastEnd;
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
     * The offset of the next token, or of the end.
     */
    public function position(): int
    {
        return $this->peek()->map(self::startOf(...))->getOrElse($this->end);
    }

    /**
     * Refuses the line as invalid at the next token.
     */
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
        $tokens = self::syntaxOf($substitution->tokens);

        return new self($this->parser, $tokens, $substitution->span->end, $depth)->wholeCommandList();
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
        $keyword = $this->keywordOf($previous);

        return $previous instanceof OperatorToken || in_array($keyword, self::COMMAND_STARTERS, true);
    }

    /**
     * The text of a token when it is an unquoted argument, the form a keyword takes, or nothing.
     */
    private function keywordOf(Token $token): string
    {
        if (! $token instanceof ArgumentToken) {
            return '';
        }

        return $this->unquotedTextOf($token->argument);
    }

    /**
     * The text of an argument when it is unquoted, or nothing for a quoted one.
     */
    private function unquotedTextOf(Argument $argument): string
    {
        if ($argument->isQuoted()) {
            return '';
        }

        return $argument->literal()->getOrElse('');
    }

    /**
     * Refuses the line where a token it needs is missing.
     */
    private function refuseMissing(): never
    {
        $this->refuse('Something the shell needs is missing here.');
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
     * The tokens the parser reads.
     *
     * @param  list<Token>  $tokens
     * @return list<Token>
     */
    private static function syntaxOf(array $tokens): array
    {
        return array_values(array_filter($tokens, self::isSyntax(...)));
    }

    /**
     * Whether the parser reads the token.
     */
    private static function isSyntax(Token $token): bool
    {
        return $token->isSyntax();
    }

    /**
     * The join an operator stands for.
     */
    private static function joinOf(OperatorToken $operator): Join
    {
        return $operator->operator->join();
    }

    /**
     * The offset a token starts at.
     */
    private static function startOf(Token $token): int
    {
        return $token->span()->start;
    }
}
