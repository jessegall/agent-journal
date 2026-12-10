<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Bus\Contracts\Command;
use App\Bus\Contracts\CommandHandler;
use App\Bus\Results\AfterCommit;
use App\Bus\Results\HandlerResult;
use App\States\AgentState;
use App\States\Contracts\Events\Event;
use App\States\Decisions\ContextLine;
use App\States\Decisions\MessageLine;
use App\States\Decisions\StateReplyDecision;
use App\Support\Data\RecordIdentity;
use App\Support\Reflection\Reflector;
use Illuminate\Database\Eloquent\Model;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar;
use PhpParser\Node\Stmt;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Fixtures\HandlerAnswerType\AfterCommitResultHandler;
use Tests\Fixtures\HandlerAnswerType\CardDrawn;
use Tests\Fixtures\HandlerAnswerType\DecisionResultHandler;
use Tests\Fixtures\HandlerAnswerType\EventResultHandler;
use Tests\Fixtures\HandlerAnswerType\WrongTypeHandler;
use Tests\Support\ScanCache\DependentFileScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A handler's result matches its command's declared result: a command answers by its result, a HandlerResult by its
 * value and a record by the RecordIdentity the bus makes of it; no protocol part, such as an AfterCommit, stands in the
 * business slot, and a void command may discard what it returns.
 *
 * @extends ArchitectureValidator<array{line: int, message: string}>
 *
 * @implements DependentFileScan<array{line: int, message: string}>
 */
final readonly class HandlerReplyTypeScan extends ArchitectureValidator implements DependentFileScan
{
    public const string MESSAGE = "%s's result %s does not match its command's declared result %s.";

    public const string PROTOCOL_MESSAGE = '%s returns the protocol part %s as its business result.';

    /**
     * Protocol parts a handler gives the bus; none of them is a business value.
     */
    private const array PROTOCOL_PIECES = [
        Event::class,
        AfterCommit::class,
        AgentState::class,
        StateReplyDecision::class,
        ContextLine::class,
        MessageLine::class,
    ];

    private DeclaredTypeReader $types;

    // ----------[ Rule ]----------

    public function __construct()
    {
        $this->types = new DeclaredTypeReader(fn (array $receivers, string $method) => null, $this->valueTypes(...));
    }

    public function key(): string
    {
        return 'handler-answer-types-6';
    }

    /**
     * A handler's findings depend on the result its command beside it declares.
     */
    public function dependenciesOf(string $path): array
    {
        return str_ends_with($path, 'Handler.php') ? [substr($path, 0, -strlen('Handler.php')).'Command.php'] : [];
    }

    public function collect(ParsedFile $file): array
    {
        $found = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Stmt\ClassMethod::class) as $method) {
            array_push($found, ...$this->handleFindings($method));
        }

        return $found;
    }

    /**
     * @return list<array{line: int, message: string}>
     */
    private function handleFindings(Stmt\ClassMethod $method): array
    {
        $class = DeclaredTypeReader::enclosing($method, Stmt\ClassLike::class);
        $handler = $class?->namespacedName?->toString();
        $command = $method->params[0]->type ?? null;

        if ($method->name->toString() !== 'handle' || $handler === null || ! $command instanceof Name
            || ! self::isA($handler, CommandHandler::class)) {
            return [];
        }

        $declared = self::declaredResultOf($command->toString());

        if ($declared === null || array_intersect($declared, ['void', 'null', 'mixed']) !== []) {
            return [];
        }

        $found = [];

        foreach (NodeIndex::findInstanceOf((array) $method->stmts, Stmt\Return_::class) as $return) {
            // A return inside a closure answers that closure, not the handler.
            if (DeclaredTypeReader::enclosing($return, Node\FunctionLike::class) !== $method) {
                continue;
            }

            $finding = $this->returnFinding($return, "{$handler}::handle", $declared);

            if ($finding !== null) {
                $found[] = $finding;
            }
        }

        return $found;
    }

    /**
     * @param  list<string>  $declared
     * @return array{line: int, message: string}|null
     */
    private function returnFinding(Stmt\Return_ $return, string $method, array $declared): array|null
    {
        $value = self::carriedValue($return->expr);

        $returned = $value === null ? ['null'] : $this->types->typesOf($value);

        if ($returned !== [] && array_all($returned, self::isOption(...))) {
            return null;
        }

        foreach ($returned as $type) {
            if (self::isA($type, Command::class)) {
                $returned = self::declaredResultOf($type) ?? [];
            }
        }

        if ($returned === [] || in_array('mixed', $returned, true)) {
            return null;
        }

        foreach ($returned as $type) {
            $piece = self::protocolPieceOf($type);
            $isAllowedEvent = $piece === Event::class && in_array('null', $declared, true);

            if ($piece !== null && ! $isAllowedEvent) {
                return ['line' => $return->getStartLine(), 'message' => sprintf(self::PROTOCOL_MESSAGE, $method, $type)];
            }
        }

        $isMatch = array_filter($returned, fn (string $type) => self::fits($type, $declared)) !== [];

        return $isMatch ? null : ['line' => $return->getStartLine(), 'message' => sprintf(
            self::MESSAGE,
            $method,
            implode('|', $returned),
            implode('|', $declared),
        )];
    }

    /**
     * The types of the expressions the declared-type reader does not know: literals, casts, yields and coalescing.
     *
     * @return list<string>|null
     */
    private function valueTypes(Expr $expression): array|null
    {
        return match (true) {
            $expression instanceof Scalar\String_, $expression instanceof Scalar\InterpolatedString,
            $expression instanceof Expr\Cast\String_ => ['string'],
            $expression instanceof Scalar\Int_, $expression instanceof Expr\Cast\Int_ => ['int'],
            $expression instanceof Scalar\Float_ => ['float'],
            $expression instanceof Expr\Array_ => ['array'],
            $expression instanceof Expr\ConstFetch => [strtolower($expression->name->toString()) === 'null' ? 'null' : 'bool'],
            $expression instanceof Expr\Yield_ && $expression->value !== null => $this->yieldTypes($expression->value),
            $expression instanceof Expr\BinaryOp\Coalesce => array_values(array_unique([
                ...array_diff($this->types->typesOf($expression->left), ['null']),
                ...$this->types->typesOf($expression->right),
            ])),
            default => null,
        };
    }

    /**
     * What a yield answers: a child command's declared result, and null for any other part.
     *
     * @return list<string>
     */
    private function yieldTypes(Expr $yielded): array
    {
        $types = $this->types->typesOf($yielded);

        foreach ($types as $type) {
            if (self::isA($type, Command::class)) {
                return self::declaredResultOf($type) ?? [];
            }
        }

        // Any other part answers null; a value the reader cannot type stays unknown.
        return array_filter($types, fn (string $type) => self::protocolPieceOf($type) !== null) !== [] ? ['null'] : [];
    }

    /**
     * The result a command class declares in its Command<TResult> tag, or its base command's such as
     * TaskCommand<TResult>; none when it declares none.
     *
     * @return list<string>|null
     */
    private static function declaredResultOf(string $command): array|null
    {
        if (! ParsedFile::isExistingClass($command)) {
            return null;
        }

        foreach (ParsedFile::reflectionOf($command)->lineage() as $class) {
            $comment = $class->documentationComment()->getOrElse('');

            $declares = self::regexMatch('/@(?:extends|implements)\s+\\\\?(?:\w+\\\\)*\w*Command<(.+)>[^<>]*$/m', $comment, $tag) === 1;

            if ($declares && $tag[1] !== 'TResult') {
                return array_map(fn (string $type) => self::resolvedName(trim($type), $class), explode('|', $tag[1]));
            }
        }

        return null;
    }

    /**
     * A type named in a tag, resolved against the class's own imports, or as written for a scalar.
     *
     * @param  Reflector<object>  $class
     */
    private static function resolvedName(string $type, Reflector $class): string
    {
        $type = ltrim($type, '?\\');

        if (in_array(strtolower($type), ['string', 'int', 'float', 'bool', 'array', 'null', 'void', 'mixed', 'true', 'false'], true)) {
            return strtolower($type);
        }

        $source = ParsedFile::textOf($class->fileName()->get());

        return self::regexMatch('/^use\s+([\w\\\\]+\\\\'.self::regexQuote($type, '/').');/m', $source, $import) === 1
            ? $import[1]
            : $class->namespaceName().'\\'.$type;
    }

    /**
     * @param  list<string>  $declared
     */
    private static function fits(string $type, array $declared): bool
    {
        foreach ($declared as $allowed) {
            $isSame = strtolower($type) === strtolower($allowed);
            $isBool = in_array($type, ['bool'], true) && in_array($allowed, ['true', 'false'], true);
            $isRecord = self::isA($type, Model::class) && self::isA($allowed, RecordIdentity::class);

            if ($isSame || $isBool || $isRecord || self::isA($type, $allowed)) {
                return true;
            }
        }

        return false;
    }

    private static function protocolPieceOf(string $type): string|null
    {
        foreach (self::PROTOCOL_PIECES as $piece) {
            if (self::isA($type, $piece)) {
                return $piece;
            }
        }

        return null;
    }

    /**
     * The value a returned HandlerResult::of carries, also when calls such as then() follow it; else what is returned.
     */
    private static function carriedValue(Expr|null $returned = null): Expr|null
    {
        $innermost = $returned;

        while ($innermost instanceof Expr\MethodCall) {
            $innermost = $innermost->var;
        }

        $isReply = $innermost instanceof Expr\StaticCall && $innermost->class instanceof Name
            && $innermost->class->toString() === HandlerResult::class && $innermost->getArgs() !== [];

        return $isReply ? $innermost->getArgs()[0]->value : $returned;
    }

    private static function isA(string $type, string $parent): bool
    {
        return ParsedFile::matchesType($type, $parent);
    }

    /**
     * An Option a handler returns holds its command's declared result, which the bus hands on as it is.
     */
    private static function isOption(string $type): bool
    {
        return in_array($type, [Option::class, Some::class, None::class], true);
    }

    // ----------[ Tests ]----------

    /**
     * A command handler's result matches its command's declared result: a returned, a yielded and a terminal command, a
     * HandlerAnswer of the declared value and a yielded AfterCommit whose reply is null all pass; a value of another type,
     * and an AfterCommit, a decision or an event standing as the business result, are found.
     */
    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            public function fixtures(): array
            {
                return [new FixtureCase('the parity shapes pass and each wrong result is found', ['tests/Fixtures/HandlerAnswerType'], [['line' => 18, 'message' => 'Tests\Fixtures\HandlerAnswerType\AfterCommitResultHandler::handle returns the protocol part App\Bus\Results\AfterCommit as its business result.'], ['line' => 14, 'message' => 'Tests\Fixtures\HandlerAnswerType\DecisionResultHandler::handle returns the protocol part App\States\Decisions\StateReplyDecision as its business result.'], ['line' => 13, 'message' => 'Tests\Fixtures\HandlerAnswerType\EventResultHandler::handle returns the protocol part Tests\Fixtures\HandlerAnswerType\CardDrawn as its business result.'], ['line' => 13, 'message' => 'Tests\Fixtures\HandlerAnswerType\WrongTypeHandler::handle\'s result int does not match its command\'s declared result string.']])];
            }

            public function test_the_parity_shapes_pass_and_each_wrong_result_is_found(): void
            {
                $found = [];

                foreach (ArchitectureTester::findingsInFolders(HandlerReplyTypeScan::class, [dirname(__DIR__, 2).'/Fixtures/HandlerAnswerType']) as $findings) {
                    foreach ($findings as $finding) {
                        $found[] = [$finding['line'], $finding['message']];
                    }
                }

                sort($found);

                $this->assertSame(
                    [
                        [13, self::protocol(EventResultHandler::class, CardDrawn::class)],
                        [13, sprintf(HandlerReplyTypeScan::MESSAGE, WrongTypeHandler::class.'::handle', 'int', 'string')],
                        [14, self::protocol(DecisionResultHandler::class, StateReplyDecision::class)],
                        [18, self::protocol(AfterCommitResultHandler::class, AfterCommit::class)],
                    ],
                    $found,
                );
            }

            public function test_every_handlers_result_matches_its_commands_declared_result(): void
            {
                $found = [];

                foreach (ArchitectureTester::findingsInFolders(HandlerReplyTypeScan::class, [app_path(), ...DomainFileReader::domainCode()]) as $path => $findings) {
                    foreach ($findings as $finding) {
                        $found[] = substr($path, strlen(base_path()) + 1).":{$finding['line']} {$finding['message']}";
                    }
                }

                $this->assertNoResults($found, implode("\n", $found));
            }

            private static function protocol(string $handler, string $piece): string
            {
                return sprintf(HandlerReplyTypeScan::PROTOCOL_MESSAGE, "{$handler}::handle", $piece);
            }
        };
    }
}
