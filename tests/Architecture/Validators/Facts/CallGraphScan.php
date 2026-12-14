<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Facts;

use App\Engine\Bus\CommandHandler;
use App\Engine\Reflection\Reflector;
use Illuminate\Database\Eloquent\Model;
use Override;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Stmt;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\MethodTypeReader;
use Tests\Architecture\Support\ModelFileList;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * What one file adds to the call graph: an edge for each call a method makes, to the method whose code runs, or to
 * "?::name" when the receiver's class cannot be told; a change for each public model method that writes its own rows;
 * and an entry for each command handler's handle().
 *
 * @phpstan-type GraphFact array{kind: 'edge'|'change'|'entry', from: string, to: string, line: int}
 *
 * @extends CodeValidator<GraphFact>
 */
final readonly class CallGraphScan extends CodeValidator
{
    /**
     * A model method's body that writes its own rows: it saves, deletes, inserts or makes a new one of itself.
     */
    private const string WRITES = '/\$this->(save|saveAndAssert|assertSaved|delete|forceDelete|update|'
        .'increment|decrement|touch)\(|new (self|static)\b|(self|static)::query\(\)->(insert|update|delete|upsert)/';

    // ----------[ Rule ]----------

    /**
     * The types a file's calls are read with come from the models, so the key holds a digest of every model file.
     */
    #[Override]
    public function key(): string
    {
        return 'call-graph-8-'.ModelFileList::digest();
    }

    /**
     * @param  ParsedFile  $file
     * @return list<GraphFact>
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $facts = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Stmt\ClassLike::class) as $type) {
            $class = $type->namespacedName?->toString();

            if ($class === null || ! ParsedFile::isLoadable($class)) {
                continue;
            }

            foreach ($type->getMethods() as $method) {
                array_push($facts, ...self::factsOf($class, $method, $file));
            }
        }

        return $facts;
    }

    /**
     * @param  string  $class
     * @param  Stmt\ClassMethod  $method
     * @param  ParsedFile  $file
     * @return list<GraphFact>
     */
    private static function factsOf(string $class, Stmt\ClassMethod $method, ParsedFile $file): array
    {
        $from = "{$class}::{$method->name->toString()}";
        $types = new MethodTypeReader($class, $method);
        $facts = [];

        foreach (NodeIndex::findInstanceOf($method->stmts ?? [], Expr\CallLike::class) as $call) {
            $to = self::targetOf($call, $types);

            if ($to !== null) {
                $facts[] = [
                    'kind' => 'edge',
                    'from' => $from,
                    'to' => $to,
                    'line' => $call->getStartLine(),
                ];
            }
        }

        if (self::isChange($class, $method, $file)) {
            $facts[] = [
                'kind' => 'change',
                'from' => $from,
                'to' => $from,
                'line' => $method->getStartLine(),
            ];
        }

        if ($method->name->toString() === 'handle' && ParsedFile::extendsType($class, CommandHandler::class)) {
            $facts[] = [
                'kind' => 'entry',
                'from' => $from,
                'to' => $from,
                'line' => $method->getStartLine(),
            ];
        }

        return $facts;
    }

    /**
     * The method a call runs, as the class whose code holds it and the method's name; "?::name" for a receiver
     * whose class cannot be told, and none for a call on a list or an option, or a call with no name.
     */
    private static function targetOf(Expr\CallLike $call, MethodTypeReader $types): string|null
    {
        $isNamed = ($call instanceof Expr\MethodCall || $call instanceof Expr\NullsafeMethodCall
            || $call instanceof Expr\StaticCall) && $call->name instanceof Node\Identifier;

        if (! $isNamed) {
            return null;
        }

        $name = $call->name->toString();
        $receiver = $types->receiverOf($call);

        return match (true) {
            $receiver === null => "?::{$name}",
            MethodTypeReader::isList($receiver) => null,
            default => self::codeOwnerOf($receiver, $name)."::{$name}",
        };
    }

    /**
     * The class or trait whose code holds the method, so a call reaches the same node the trait's own file adds.
     */
    public static function codeOwnerOf(string $receiver, string $name): string
    {
        static $owners = [];

        return $owners["{$receiver}::{$name}"] ??= self::readCodeOwnerOf($receiver, $name);
    }

    /**
     * @param  string  $receiver
     * @param  string  $name
     * @return string
     */
    private static function readCodeOwnerOf(string $receiver, string $name): string
    {
        // parent and self name no class to reflect, and a closure has no reflected __invoke.
        if (! ParsedFile::isLoadable($receiver) || ! ParsedFile::reflectionOf($receiver)->hasMethod($name)) {
            return $receiver;
        }

        $method = ParsedFile::reflectionOf($receiver)->method($name);
        $declaring = $method->declaringClass();
        $file = $method->fileName()->getOrElse('');

        if ($file === $declaring->fileName()->getOrElse('')) {
            return $declaring->name();
        }

        return self::traitHolding($declaring, $file) ?? $declaring->name();
    }

    /**
     * @param  Reflector<object>  $class
     * @param  string  $file
     * @return string|null
     */
    private static function traitHolding(Reflector $class, string $file): string|null
    {
        foreach ($class->traits() as $trait) {
            if ($trait->fileName()->getOrElse('') === $file) {
                return $trait->name();
            }

            $nested = self::traitHolding($trait, $file);

            if ($nested !== null) {
                return $nested;
            }
        }

        return null;
    }

    /**
     * Whether a public method of a model writes its own rows, itself or through a private method of its class; a
     * read-only model, a view over another model's table, writes none.
     */
    private static function isChange(string $class, Stmt\ClassMethod $method, ParsedFile $file): bool
    {
        $isModel = ParsedFile::extendsType($class, Model::class);

        if (! $isModel || ! $method->isPublic()) {
            return false;
        }

        return self::writes($method, $file) || array_any(
            self::privateMethodsCalled($method),
            static fn (Stmt\ClassMethod $private) => self::writes($private, $file),
        );
    }

    /**
     * @param  Stmt\ClassMethod  $method
     * @param  ParsedFile  $file
     * @return bool
     */
    private static function writes(Stmt\ClassMethod $method, ParsedFile $file): bool
    {
        $start = $method->getStartFilePos();
        $body = substr($file->code, $start, $method->getEndFilePos() - $start + 1);

        return self::regexMatch(self::WRITES, $body) === 1;
    }

    /**
     * @param  Stmt\ClassMethod  $method
     * @return list<Stmt\ClassMethod>
     */
    private static function privateMethodsCalled(Stmt\ClassMethod $method): array
    {
        $type = $method->getAttribute('parent');
        $called = [];

        if (! $type instanceof Stmt\ClassLike) {
            return [];
        }

        foreach (NodeIndex::findInstanceOf($method->stmts ?? [], Expr\MethodCall::class) as $call) {
            $isCallOnSelf = $call->var instanceof Expr\Variable && $call->var->name === 'this'
                && $call->name instanceof Node\Identifier;

            $private = $isCallOnSelf ? $type->getMethod($call->name->toString()) : null;

            if ($private !== null && ! $private->isPublic()) {
                $called[] = $private;
            }
        }

        return $called;
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say: none written yet.
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new FixtureCase('each type of dependency is found and a validator a calculator and the outside are not (1)', ['tests/Fixtures/HandlerDependencies'], [
                        [
                            'kind' => 'edge',
                            'from' => 'Tests\Fixtures\HandlerDependencies\DatabaseReminderStore::newestDueAt',
                            'to' => '?::value',
                            'line' => 14,
                        ],
                        [
                            'kind' => 'edge',
                            'from' => 'Tests\Fixtures\HandlerDependencies\DatabaseReminderStore::newestDueAt',
                            'to' => '?::latest',
                            'line' => 14,
                        ],
                        [
                            'kind' => 'edge',
                            'from' => 'Tests\Fixtures\HandlerDependencies\DatabaseReminderStore::newestDueAt',
                            'to' => 'Illuminate\Database\Eloquent\Model::query',
                            'line' => 14,
                        ],
                        [
                            'kind' => 'edge',
                            'from' => 'Tests\Fixtures\HandlerDependencies\FireReminderHandler::handle',
                            'to' => 'Tests\Fixtures\HandlerDependencies\Reminder::resource',
                            'line' => 34,
                        ],
                        [
                            'kind' => 'edge',
                            'from' => 'Tests\Fixtures\HandlerDependencies\FireReminderHandler::handle',
                            'to' => 'Tests\Fixtures\HandlerDependencies\ReminderValidator::isDue',
                            'line' => 36,
                        ],
                        [
                            'kind' => 'edge',
                            'from' => 'Tests\Fixtures\HandlerDependencies\FireReminderHandler::handle',
                            'to' => 'Tests\Fixtures\HandlerDependencies\SnoozeCalculator::nextDueAt',
                            'line' => 40,
                        ],
                        [
                            'kind' => 'edge',
                            'from' => 'Tests\Fixtures\HandlerDependencies\FireReminderHandler::handle',
                            'to' => 'Tests\Fixtures\HandlerDependencies\Reminder::snoozeUntil',
                            'line' => 41,
                        ],
                        [
                            'kind' => 'edge',
                            'from' => 'Tests\Fixtures\HandlerDependencies\FireReminderHandler::handle',
                            'to' => 'Tests\Fixtures\HandlerDependencies\CalendarService::moveEvent',
                            'line' => 42,
                        ],
                        [
                            'kind' => 'edge',
                            'from' => 'Tests\Fixtures\HandlerDependencies\FireReminderHandler::handle',
                            'to' => 'Tests\Fixtures\HandlerDependencies\ReminderFormatter::lineOf',
                            'line' => 42,
                        ],
                        [
                            'kind' => 'edge',
                            'from' => 'Tests\Fixtures\HandlerDependencies\FireReminderHandler::handle',
                            'to' => 'Tests\Fixtures\HandlerDependencies\FireReminderHandler::record',
                            'line' => 43,
                        ],
                        [
                            'kind' => 'entry',
                            'from' => 'Tests\Fixtures\HandlerDependencies\FireReminderHandler::handle',
                            'to' => 'Tests\Fixtures\HandlerDependencies\FireReminderHandler::handle',
                            'line' => 32,
                        ],
                        [
                            'kind' => 'edge',
                            'from' => 'Tests\Fixtures\HandlerDependencies\FireReminderHandler::record',
                            'to' => 'Tests\Fixtures\HandlerDependencies\CalendarService::moveEvent',
                            'line' => 51,
                        ],
                        [
                            'kind' => 'edge',
                            'from' => 'Tests\Fixtures\HandlerDependencies\FireReminderHandler::record',
                            'to' => 'Tests\Fixtures\HandlerDependencies\ReminderLabeler::labelOf',
                            'line' => 51,
                        ],
                        [
                            'kind' => 'edge',
                            'from' => 'Tests\Fixtures\HandlerDependencies\FireReminderHandler::record',
                            'to' => 'Tests\Fixtures\HandlerDependencies\ReminderQuery::newestDueAt',
                            'line' => 51,
                        ],
                        [
                            'kind' => 'edge',
                            'from' => 'Tests\Fixtures\HandlerDependencies\FireReminderHandler::record',
                            'to' => 'Tests\Fixtures\HandlerDependencies\CalendarService::moveEvent',
                            'line' => 52,
                        ],
                        [
                            'kind' => 'edge',
                            'from' => 'Tests\Fixtures\HandlerDependencies\FireReminderHandler::record',
                            'to' => 'Tests\Fixtures\HandlerDependencies\ReminderFinder::dueAtOf',
                            'line' => 52,
                        ],
                        [
                            'kind' => 'edge',
                            'from' => 'Tests\Fixtures\HandlerDependencies\FireReminderHandler::record',
                            'to' => 'Illuminate\Database\Eloquent\Model::getKey',
                            'line' => 52,
                        ],
                        [
                            'kind' => 'edge',
                            'from' => 'Tests\Fixtures\HandlerDependencies\FireReminderHandler::record',
                            'to' => 'Tests\Fixtures\HandlerDependencies\ReminderStore::newestDueAt',
                            'line' => 52,
                        ],
                        [
                            'kind' => 'edge',
                            'from' => 'Tests\Fixtures\HandlerDependencies\FireReminderHandler::record',
                            'to' => 'Tests\Fixtures\HandlerDependencies\CalendarService::moveEvent',
                            'line' => 53,
                        ],
                        [
                            'kind' => 'edge',
                            'from' => 'Tests\Fixtures\HandlerDependencies\FireReminderHandler::record',
                            'to' => 'Tests\Fixtures\HandlerDependencies\ReminderSummary::lineOf',
                            'line' => 53,
                        ],
                        [
                            'kind' => 'edge',
                            'from' => 'Tests\Fixtures\HandlerDependencies\FireReminderHandler::record',
                            'to' => 'Tests\Fixtures\HandlerDependencies\ReminderHistory::lastSnoozeOf',
                            'line' => 54,
                        ],
                        [
                            'kind' => 'edge',
                            'from' => 'Tests\Fixtures\HandlerDependencies\FireReminderHandler::record',
                            'to' => 'Tests\Fixtures\HandlerDependencies\ReminderArchiver::archive',
                            'line' => 55,
                        ],
                        [
                            'kind' => 'edge',
                            'from' => 'Tests\Fixtures\HandlerDependencies\FireReminderHandler::record',
                            'to' => 'Tests\Fixtures\HandlerDependencies\ReminderNotifier::notify',
                            'line' => 56,
                        ],
                        [
                            'kind' => 'edge',
                            'from' => 'Tests\Fixtures\HandlerDependencies\FireReminderHandler::record',
                            'to' => 'Tests\Fixtures\HandlerDependencies\ReminderCounter::countFired',
                            'line' => 57,
                        ],
                        [
                            'kind' => 'edge',
                            'from' => 'Tests\Fixtures\HandlerDependencies\Reminder::isDue',
                            'to' => 'Illuminate\Database\Eloquent\Concerns\HasAttributes::getAttribute',
                            'line' => 18,
                        ],
                        [
                            'kind' => 'edge',
                            'from' => 'Tests\Fixtures\HandlerDependencies\Reminder::snoozeUntil',
                            'to' => 'Illuminate\Database\Eloquent\Concerns\HasAttributes::setAttribute',
                            'line' => 23,
                        ],
                        [
                            'kind' => 'edge',
                            'from' => 'Tests\Fixtures\HandlerDependencies\Reminder::resource',
                            'to' => 'Illuminate\Database\Eloquent\Model::getKey',
                            'line' => 28,
                        ],
                        [
                            'kind' => 'edge',
                            'from' => 'Tests\Fixtures\HandlerDependencies\Reminder::resource',
                            'to' => 'Illuminate\Database\Eloquent\Concerns\HasAttributes::getAttribute',
                            'line' => 28,
                        ],
                        [
                            'kind' => 'edge',
                            'from' => 'Tests\Fixtures\HandlerDependencies\Reminder::resource',
                            'to' => 'Tests\Fixtures\HandlerDependencies\Reminder::isDue',
                            'line' => 28,
                        ],
                        [
                            'kind' => 'edge',
                            'from' => 'Tests\Fixtures\HandlerDependencies\Reminder::archive',
                            'to' => 'Illuminate\Database\Eloquent\Concerns\HasAttributes::setAttribute',
                            'line' => 33,
                        ],
                        [
                            'kind' => 'edge',
                            'from' => 'Tests\Fixtures\HandlerDependencies\Reminder::archive',
                            'to' => 'Illuminate\Database\Eloquent\Model::save',
                            'line' => 34,
                        ],
                        [
                            'kind' => 'change',
                            'from' => 'Tests\Fixtures\HandlerDependencies\Reminder::archive',
                            'to' => 'Tests\Fixtures\HandlerDependencies\Reminder::archive',
                            'line' => 31,
                        ],
                        [
                            'kind' => 'edge',
                            'from' => 'Tests\Fixtures\HandlerDependencies\Reminder::snoozes',
                            'to' => 'Illuminate\Database\Eloquent\Concerns\HasRelationships::hasMany',
                            'line' => 42,
                        ],
                        [
                            'kind' => 'edge',
                            'from' => 'Tests\Fixtures\HandlerDependencies\ReminderArchiver::archive',
                            'to' => 'Tests\Fixtures\HandlerDependencies\Reminder::archive',
                            'line' => 14,
                        ],
                        [
                            'kind' => 'edge',
                            'from' => 'Tests\Fixtures\HandlerDependencies\ReminderFinder::dueAtOf',
                            'to' => '?::getAttribute',
                            'line' => 15,
                        ],
                        [
                            'kind' => 'edge',
                            'from' => 'Tests\Fixtures\HandlerDependencies\ReminderFinder::dueAtOf',
                            'to' => 'App\Deprecated\Support\Resolver\AbstractResolver::resolve',
                            'line' => 15,
                        ],
                        [
                            'kind' => 'edge',
                            'from' => 'Tests\Fixtures\HandlerDependencies\ReminderFinder::dueAtOf',
                            'to' => 'App\Deprecated\Support\Resolver\ModelResolver::one',
                            'line' => 15,
                        ],
                        [
                            'kind' => 'edge',
                            'from' => 'Tests\Fixtures\HandlerDependencies\ReminderFormatter::newestLine',
                            'to' => '?::value',
                            'line' => 20,
                        ],
                        [
                            'kind' => 'edge',
                            'from' => 'Tests\Fixtures\HandlerDependencies\ReminderFormatter::newestLine',
                            'to' => '?::latest',
                            'line' => 20,
                        ],
                        [
                            'kind' => 'edge',
                            'from' => 'Tests\Fixtures\HandlerDependencies\ReminderFormatter::newestLine',
                            'to' => 'Illuminate\Database\Eloquent\Model::query',
                            'line' => 20,
                        ],
                        [
                            'kind' => 'edge',
                            'from' => 'Tests\Fixtures\HandlerDependencies\ReminderHistory::lastSnoozeOf',
                            'to' => '?::first',
                            'line' => 14,
                        ],
                        [
                            'kind' => 'edge',
                            'from' => 'Tests\Fixtures\HandlerDependencies\ReminderHistory::lastSnoozeOf',
                            'to' => 'Tests\Fixtures\HandlerDependencies\Reminder::snoozes',
                            'line' => 14,
                        ],
                        [
                            'kind' => 'edge',
                            'from' => 'Tests\Fixtures\HandlerDependencies\ReminderLabeler::labelOf',
                            'to' => 'Illuminate\Database\Eloquent\Model::getKey',
                            'line' => 15,
                        ],
                        [
                            'kind' => 'edge',
                            'from' => 'Tests\Fixtures\HandlerDependencies\ReminderNotifier::notify',
                            'to' => 'Illuminate\Database\Eloquent\Model::getKey',
                            'line' => 14,
                        ],
                        [
                            'kind' => 'edge',
                            'from' => 'Tests\Fixtures\HandlerDependencies\ReminderQuery::newestDueAt',
                            'to' => '?::value',
                            'line' => 14,
                        ],
                        [
                            'kind' => 'edge',
                            'from' => 'Tests\Fixtures\HandlerDependencies\ReminderQuery::newestDueAt',
                            'to' => '?::latest',
                            'line' => 14,
                        ],
                        [
                            'kind' => 'edge',
                            'from' => 'Tests\Fixtures\HandlerDependencies\ReminderQuery::newestDueAt',
                            'to' => 'Illuminate\Database\Eloquent\Model::query',
                            'line' => 14,
                        ],
                        [
                            'kind' => 'edge',
                            'from' => 'Tests\Fixtures\HandlerDependencies\ReminderSummary::lineOf',
                            'to' => 'Illuminate\Database\Eloquent\Model::getKey',
                            'line' => 16,
                        ],
                        [
                            'kind' => 'edge',
                            'from' => 'Tests\Fixtures\HandlerDependencies\ReminderSummary::lineOf',
                            'to' => 'Tests\Fixtures\HandlerDependencies\ReminderQuery::newestDueAt',
                            'line' => 16,
                        ],
                    ]),
                    new FixtureCase('no class a handler uses reads writes dispatches or keeps state (1)', ['tests/Fixtures/HandlerDependencies'], [
                        [
                            'kind' => 'edge',
                            'from' => 'Tests\Fixtures\HandlerDependencies\DatabaseReminderStore::newestDueAt',
                            'to' => '?::value',
                            'line' => 14,
                        ],
                        [
                            'kind' => 'edge',
                            'from' => 'Tests\Fixtures\HandlerDependencies\DatabaseReminderStore::newestDueAt',
                            'to' => '?::latest',
                            'line' => 14,
                        ],
                        [
                            'kind' => 'edge',
                            'from' => 'Tests\Fixtures\HandlerDependencies\DatabaseReminderStore::newestDueAt',
                            'to' => 'Illuminate\Database\Eloquent\Model::query',
                            'line' => 14,
                        ],
                        [
                            'kind' => 'edge',
                            'from' => 'Tests\Fixtures\HandlerDependencies\FireReminderHandler::handle',
                            'to' => 'Tests\Fixtures\HandlerDependencies\Reminder::resource',
                            'line' => 34,
                        ],
                        [
                            'kind' => 'edge',
                            'from' => 'Tests\Fixtures\HandlerDependencies\FireReminderHandler::handle',
                            'to' => 'Tests\Fixtures\HandlerDependencies\ReminderValidator::isDue',
                            'line' => 36,
                        ],
                        [
                            'kind' => 'edge',
                            'from' => 'Tests\Fixtures\HandlerDependencies\FireReminderHandler::handle',
                            'to' => 'Tests\Fixtures\HandlerDependencies\SnoozeCalculator::nextDueAt',
                            'line' => 40,
                        ],
                        [
                            'kind' => 'edge',
                            'from' => 'Tests\Fixtures\HandlerDependencies\FireReminderHandler::handle',
                            'to' => 'Tests\Fixtures\HandlerDependencies\Reminder::snoozeUntil',
                            'line' => 41,
                        ],
                        [
                            'kind' => 'edge',
                            'from' => 'Tests\Fixtures\HandlerDependencies\FireReminderHandler::handle',
                            'to' => 'Tests\Fixtures\HandlerDependencies\CalendarService::moveEvent',
                            'line' => 42,
                        ],
                        [
                            'kind' => 'edge',
                            'from' => 'Tests\Fixtures\HandlerDependencies\FireReminderHandler::handle',
                            'to' => 'Tests\Fixtures\HandlerDependencies\ReminderFormatter::lineOf',
                            'line' => 42,
                        ],
                        [
                            'kind' => 'edge',
                            'from' => 'Tests\Fixtures\HandlerDependencies\FireReminderHandler::handle',
                            'to' => 'Tests\Fixtures\HandlerDependencies\FireReminderHandler::record',
                            'line' => 43,
                        ],
                        [
                            'kind' => 'entry',
                            'from' => 'Tests\Fixtures\HandlerDependencies\FireReminderHandler::handle',
                            'to' => 'Tests\Fixtures\HandlerDependencies\FireReminderHandler::handle',
                            'line' => 32,
                        ],
                        [
                            'kind' => 'edge',
                            'from' => 'Tests\Fixtures\HandlerDependencies\FireReminderHandler::record',
                            'to' => 'Tests\Fixtures\HandlerDependencies\CalendarService::moveEvent',
                            'line' => 51,
                        ],
                        [
                            'kind' => 'edge',
                            'from' => 'Tests\Fixtures\HandlerDependencies\FireReminderHandler::record',
                            'to' => 'Tests\Fixtures\HandlerDependencies\ReminderLabeler::labelOf',
                            'line' => 51,
                        ],
                        [
                            'kind' => 'edge',
                            'from' => 'Tests\Fixtures\HandlerDependencies\FireReminderHandler::record',
                            'to' => 'Tests\Fixtures\HandlerDependencies\ReminderQuery::newestDueAt',
                            'line' => 51,
                        ],
                        [
                            'kind' => 'edge',
                            'from' => 'Tests\Fixtures\HandlerDependencies\FireReminderHandler::record',
                            'to' => 'Tests\Fixtures\HandlerDependencies\CalendarService::moveEvent',
                            'line' => 52,
                        ],
                        [
                            'kind' => 'edge',
                            'from' => 'Tests\Fixtures\HandlerDependencies\FireReminderHandler::record',
                            'to' => 'Tests\Fixtures\HandlerDependencies\ReminderFinder::dueAtOf',
                            'line' => 52,
                        ],
                        [
                            'kind' => 'edge',
                            'from' => 'Tests\Fixtures\HandlerDependencies\FireReminderHandler::record',
                            'to' => 'Illuminate\Database\Eloquent\Model::getKey',
                            'line' => 52,
                        ],
                        [
                            'kind' => 'edge',
                            'from' => 'Tests\Fixtures\HandlerDependencies\FireReminderHandler::record',
                            'to' => 'Tests\Fixtures\HandlerDependencies\ReminderStore::newestDueAt',
                            'line' => 52,
                        ],
                        [
                            'kind' => 'edge',
                            'from' => 'Tests\Fixtures\HandlerDependencies\FireReminderHandler::record',
                            'to' => 'Tests\Fixtures\HandlerDependencies\CalendarService::moveEvent',
                            'line' => 53,
                        ],
                        [
                            'kind' => 'edge',
                            'from' => 'Tests\Fixtures\HandlerDependencies\FireReminderHandler::record',
                            'to' => 'Tests\Fixtures\HandlerDependencies\ReminderSummary::lineOf',
                            'line' => 53,
                        ],
                        [
                            'kind' => 'edge',
                            'from' => 'Tests\Fixtures\HandlerDependencies\FireReminderHandler::record',
                            'to' => 'Tests\Fixtures\HandlerDependencies\ReminderHistory::lastSnoozeOf',
                            'line' => 54,
                        ],
                        [
                            'kind' => 'edge',
                            'from' => 'Tests\Fixtures\HandlerDependencies\FireReminderHandler::record',
                            'to' => 'Tests\Fixtures\HandlerDependencies\ReminderArchiver::archive',
                            'line' => 55,
                        ],
                        [
                            'kind' => 'edge',
                            'from' => 'Tests\Fixtures\HandlerDependencies\FireReminderHandler::record',
                            'to' => 'Tests\Fixtures\HandlerDependencies\ReminderNotifier::notify',
                            'line' => 56,
                        ],
                        [
                            'kind' => 'edge',
                            'from' => 'Tests\Fixtures\HandlerDependencies\FireReminderHandler::record',
                            'to' => 'Tests\Fixtures\HandlerDependencies\ReminderCounter::countFired',
                            'line' => 57,
                        ],
                        [
                            'kind' => 'edge',
                            'from' => 'Tests\Fixtures\HandlerDependencies\Reminder::isDue',
                            'to' => 'Illuminate\Database\Eloquent\Concerns\HasAttributes::getAttribute',
                            'line' => 18,
                        ],
                        [
                            'kind' => 'edge',
                            'from' => 'Tests\Fixtures\HandlerDependencies\Reminder::snoozeUntil',
                            'to' => 'Illuminate\Database\Eloquent\Concerns\HasAttributes::setAttribute',
                            'line' => 23,
                        ],
                        [
                            'kind' => 'edge',
                            'from' => 'Tests\Fixtures\HandlerDependencies\Reminder::resource',
                            'to' => 'Illuminate\Database\Eloquent\Model::getKey',
                            'line' => 28,
                        ],
                        [
                            'kind' => 'edge',
                            'from' => 'Tests\Fixtures\HandlerDependencies\Reminder::resource',
                            'to' => 'Illuminate\Database\Eloquent\Concerns\HasAttributes::getAttribute',
                            'line' => 28,
                        ],
                        [
                            'kind' => 'edge',
                            'from' => 'Tests\Fixtures\HandlerDependencies\Reminder::resource',
                            'to' => 'Tests\Fixtures\HandlerDependencies\Reminder::isDue',
                            'line' => 28,
                        ],
                        [
                            'kind' => 'edge',
                            'from' => 'Tests\Fixtures\HandlerDependencies\Reminder::archive',
                            'to' => 'Illuminate\Database\Eloquent\Concerns\HasAttributes::setAttribute',
                            'line' => 33,
                        ],
                        [
                            'kind' => 'edge',
                            'from' => 'Tests\Fixtures\HandlerDependencies\Reminder::archive',
                            'to' => 'Illuminate\Database\Eloquent\Model::save',
                            'line' => 34,
                        ],
                        [
                            'kind' => 'change',
                            'from' => 'Tests\Fixtures\HandlerDependencies\Reminder::archive',
                            'to' => 'Tests\Fixtures\HandlerDependencies\Reminder::archive',
                            'line' => 31,
                        ],
                        [
                            'kind' => 'edge',
                            'from' => 'Tests\Fixtures\HandlerDependencies\Reminder::snoozes',
                            'to' => 'Illuminate\Database\Eloquent\Concerns\HasRelationships::hasMany',
                            'line' => 42,
                        ],
                        [
                            'kind' => 'edge',
                            'from' => 'Tests\Fixtures\HandlerDependencies\ReminderArchiver::archive',
                            'to' => 'Tests\Fixtures\HandlerDependencies\Reminder::archive',
                            'line' => 14,
                        ],
                        [
                            'kind' => 'edge',
                            'from' => 'Tests\Fixtures\HandlerDependencies\ReminderFinder::dueAtOf',
                            'to' => '?::getAttribute',
                            'line' => 15,
                        ],
                        [
                            'kind' => 'edge',
                            'from' => 'Tests\Fixtures\HandlerDependencies\ReminderFinder::dueAtOf',
                            'to' => 'App\Deprecated\Support\Resolver\AbstractResolver::resolve',
                            'line' => 15,
                        ],
                        [
                            'kind' => 'edge',
                            'from' => 'Tests\Fixtures\HandlerDependencies\ReminderFinder::dueAtOf',
                            'to' => 'App\Deprecated\Support\Resolver\ModelResolver::one',
                            'line' => 15,
                        ],
                        [
                            'kind' => 'edge',
                            'from' => 'Tests\Fixtures\HandlerDependencies\ReminderFormatter::newestLine',
                            'to' => '?::value',
                            'line' => 20,
                        ],
                        [
                            'kind' => 'edge',
                            'from' => 'Tests\Fixtures\HandlerDependencies\ReminderFormatter::newestLine',
                            'to' => '?::latest',
                            'line' => 20,
                        ],
                        [
                            'kind' => 'edge',
                            'from' => 'Tests\Fixtures\HandlerDependencies\ReminderFormatter::newestLine',
                            'to' => 'Illuminate\Database\Eloquent\Model::query',
                            'line' => 20,
                        ],
                        [
                            'kind' => 'edge',
                            'from' => 'Tests\Fixtures\HandlerDependencies\ReminderHistory::lastSnoozeOf',
                            'to' => '?::first',
                            'line' => 14,
                        ],
                        [
                            'kind' => 'edge',
                            'from' => 'Tests\Fixtures\HandlerDependencies\ReminderHistory::lastSnoozeOf',
                            'to' => 'Tests\Fixtures\HandlerDependencies\Reminder::snoozes',
                            'line' => 14,
                        ],
                        [
                            'kind' => 'edge',
                            'from' => 'Tests\Fixtures\HandlerDependencies\ReminderLabeler::labelOf',
                            'to' => 'Illuminate\Database\Eloquent\Model::getKey',
                            'line' => 15,
                        ],
                        [
                            'kind' => 'edge',
                            'from' => 'Tests\Fixtures\HandlerDependencies\ReminderNotifier::notify',
                            'to' => 'Illuminate\Database\Eloquent\Model::getKey',
                            'line' => 14,
                        ],
                        [
                            'kind' => 'edge',
                            'from' => 'Tests\Fixtures\HandlerDependencies\ReminderQuery::newestDueAt',
                            'to' => '?::value',
                            'line' => 14,
                        ],
                        [
                            'kind' => 'edge',
                            'from' => 'Tests\Fixtures\HandlerDependencies\ReminderQuery::newestDueAt',
                            'to' => '?::latest',
                            'line' => 14,
                        ],
                        [
                            'kind' => 'edge',
                            'from' => 'Tests\Fixtures\HandlerDependencies\ReminderQuery::newestDueAt',
                            'to' => 'Illuminate\Database\Eloquent\Model::query',
                            'line' => 14,
                        ],
                        [
                            'kind' => 'edge',
                            'from' => 'Tests\Fixtures\HandlerDependencies\ReminderSummary::lineOf',
                            'to' => 'Illuminate\Database\Eloquent\Model::getKey',
                            'line' => 16,
                        ],
                        [
                            'kind' => 'edge',
                            'from' => 'Tests\Fixtures\HandlerDependencies\ReminderSummary::lineOf',
                            'to' => 'Tests\Fixtures\HandlerDependencies\ReminderQuery::newestDueAt',
                            'line' => 16,
                        ],
                    ]),
                ];
            }
        };
    }
}
