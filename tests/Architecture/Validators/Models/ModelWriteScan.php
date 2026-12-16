<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Models;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Stmt;
use PhpParser\PrettyPrinter\Standard;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\MethodReceiverReader;
use Tests\Architecture\Support\ReceiverOrigin;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * What each method of the classes and traits of one file writes: the writes that leave its own row, each with its
 * line and the call that makes it, the calls it makes on other receivers, which ModelWriteRule resolves against every
 * model, and whether it writes its own row.
 *
 * @phpstan-type Write array{line: int, form: string, evidence: string}
 * @phpstan-type Call array{line: int, class: string|null, method: string, evidence: string}
 * @phpstan-type Method array{
 *     name: string, static: bool, writesSelfRecord: bool, writes: list<Write>, calls: list<Call>, selfCalls: list<string>
 * }
 * @phpstan-type Type array{
 *     type: string, name: string, isTrait: bool, records: bool, traits: list<string>, touchesOwnersAt: int|null,
 *     methods: list<Method>
 * }
 *
 * @extends CodeValidator<Type>
 */
final readonly class ModelWriteScan extends CodeValidator
{
    /**
     * The contract and trait of a model that records the facts of its writes.
     */
    public const string EVENT_SOURCE = 'App\Deprecated\Models\Support\Contracts\EventSource';

    /**
     * The raises events.
     */
    public const string RAISES_EVENTS = 'App\Deprecated\Records\Concerns\RaisesEvents';

    /**
     * The Eloquent calls that write a row, a relation or a pivot.
     */
    private const array WRITES = [
        'save',
        'update',
        'delete',
        'forceDelete',
        'restore',
        'push',
        'touch',
        'create',
        'createMany',
        'createQuietly',
        'forceCreate',
        'insert',
        'insertOrIgnore',
        'insertGetId',
        'insertUsing',
        'upsert',
        'updateOrCreate',
        'updateOrInsert',
        'firstOrCreate',
        'increment',
        'decrement',
        'incrementEach',
        'decrementEach',
        'saveMany',
        'attach',
        'detach',
        'sync',
        'syncWithoutDetaching',
        'syncWithPivotValues',
        'toggle',
        'updateExistingPivot',
        'saveQuietly',
        'updateQuietly',
        'deleteQuietly',
        'touchQuietly',
        'forceDeleteQuietly',
        'truncate',
    ];

    /**
     * The writes a model may make on its own row.
     */
    private const array SELF_RECORD_WRITES = [
        'save',
        'update',
        'delete',
        'forceDelete',
        'restore',
        'touch',
        'increment',
        'decrement',
        'incrementEach',
        'decrementEach',
        'saveQuietly',
        'updateQuietly',
        'deleteQuietly',
        'touchQuietly',
        'forceDeleteQuietly',
    ];

    /**
     * The writes the capture of an event-recording model cannot see.
     */
    private const array QUIET_WRITES = [
        'increment',
        'decrement',
        'incrementEach',
        'decrementEach',
        'saveQuietly',
        'updateQuietly',
        'deleteQuietly',
        'touchQuietly',
        'forceDeleteQuietly',
        'insertOrIgnore',
        'upsert',
        'withoutEvents',
    ];

    /**
     * The inserts.
     */
    private const array INSERTS = [
        'insert',
        'insertOrIgnore',
        'insertGetId',
        'insertUsing',
        'upsert',
    ];

    /**
     * The finds or creates.
     */
    private const array FINDS_OR_CREATES = [
        'firstOrCreate',
        'updateOrCreate',
        'updateOrInsert',
    ];

    /**
     * The dispatch functions.
     */
    private const array DISPATCH_FUNCTIONS = [
        'dispatch',
        'dispatch_sync',
        'event',
        'broadcast',
    ];

    /**
     * The file functions.
     */
    private const array FILE_FUNCTIONS = [
        'file_put_contents',
        'fopen',
        'fwrite',
        'mkdir',
        'rmdir',
        'unlink',
        'rename',
        'copy',
        'touch',
        'chmod',
        'symlink',
        'link',
        'tempnam',
    ];

    /**
     * The process functions.
     */
    private const array PROCESS_FUNCTIONS = [
        'proc_open',
        'exec',
        'shell_exec',
        'system',
        'passthru',
        'popen',
        'pcntl_exec',
    ];

    /**
     * The dynamic functions.
     */
    private const array DYNAMIC_FUNCTIONS = [
        'call_user_func',
        'call_user_func_array',
    ];

    /**
     * The facades whose calls dispatch or write outside the row, and what each does.
     */
    private const array FACADES = [
        'Illuminate\Support\Facades\DB' => 'writes the database directly',
        'Illuminate\Support\Facades\Event' => 'dispatches',
        'Illuminate\Support\Facades\Bus' => 'dispatches',
        'Illuminate\Support\Facades\Queue' => 'dispatches',
        'Illuminate\Support\Facades\Broadcast' => 'dispatches',
        'Illuminate\Support\Facades\Mail' => 'dispatches',
        'Illuminate\Support\Facades\Notification' => 'dispatches',
        'Illuminate\Support\Facades\Artisan' => 'runs a console command',
        'Illuminate\Support\Facades\Storage' => 'writes a file',
        'Illuminate\Support\Facades\File' => 'writes a file',
        'Illuminate\Support\Facades\Process' => 'starts a process',
    ];

    /**
     * The services a model may not take from the container, since each one writes or dispatches.
     */
    private const array WRITING_SERVICES = [
        'Illuminate\Contracts\Events\Dispatcher',
        'Illuminate\Events\Dispatcher',
        'Illuminate\Contracts\Bus\Dispatcher',
        'Illuminate\Bus\Dispatcher',
        'App\Engine\Bus\Contracts\CommandBus',
        'Illuminate\Contracts\Queue\Queue',
        'Illuminate\Database\DatabaseManager',
        'Illuminate\Database\ConnectionInterface',
        'Illuminate\Contracts\Filesystem\Filesystem',
        'Illuminate\Filesystem\Filesystem',
        'events',
        'db',
        'bus',
        'queue',
        'files',
        'filesystem',
    ];

    /**
     * The model events.
     */
    private const array MODEL_EVENTS = [
        'creating',
        'created',
        'updating',
        'updated',
        'saving',
        'saved',
        'deleting',
        'deleted',
        'restoring',
        'restored',
        'observe',
    ];

    /**
     * The process classes.
     */
    private const array PROCESS_CLASSES = ['Symfony\Component\Process\Process'];

    // ----------[ Rule ]----------

    /**
     * Whether the method is one of Eloquent's own writes.
     */
    public static function isWrite(string $method): bool
    {
        return in_array($method, self::WRITES, true);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'model-writes-4';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        return self::of($file);
    }

    /**
     * The short name of a class, without its namespace.
     */
    public static function shortName(string $class): string
    {
        return substr((string) strrchr('\\'.$class, '\\'), 1);
    }

    /**
     * @param  ParsedFile  $file
     * @return list<Type>
     */
    public static function of(ParsedFile $file): array
    {
        $scan = new self();
        $types = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Stmt\ClassLike::class) as $type) {
            if (! $type instanceof Stmt\Class_ && ! $type instanceof Stmt\Trait_ || $type->namespacedName === null) {
                continue;
            }

            $types[] = $scan->typeOf($type);
        }

        return $types;
    }

    /**
     * The method name of a call on an object, when the code names it.
     */
    private static function methodNameOf(Node $call): string|null
    {
        $isMethodCall = $call instanceof Expr\MethodCall || $call instanceof Expr\NullsafeMethodCall;

        if ($isMethodCall && $call->name instanceof Node\Identifier) {
            return $call->name->toString();
        }

        return null;
    }

    /**
     * The object a named method is called on, when the call is one.
     */
    private static function objectOf(Expr\CallLike $call): Expr|null
    {
        $isMethodCall = $call instanceof Expr\MethodCall || $call instanceof Expr\NullsafeMethodCall;

        if ($isMethodCall && $call->name instanceof Node\Identifier) {
            return $call->var;
        }

        return null;
    }

    /**
     * The class and method of a static call, when the code names both.
     *
     * @param  Node  $call
     * @return array{string, string}|null
     */
    private static function staticCallOf(Node $call): array|null
    {
        $isNamed = $call instanceof Expr\StaticCall
            && $call->class instanceof Node\Name
            && $call->name instanceof Node\Identifier;

        if ($isNamed) {
            return [
                $call->class->toString(),
                $call->name->toString(),
            ];
        }

        return null;
    }

    /**
     * @param  Stmt\Class_|Stmt\Trait_  $type
     * @return Type
     */
    private function typeOf(Stmt\Class_|Stmt\Trait_ $type): array
    {
        $traits = [];

        foreach ($type->getTraitUses() as $use) {
            foreach ($use->traits as $trait) {
                $traits[] = $trait->toString();
            }
        }

        $implements = $type instanceof Stmt\Class_ ? $type->implements : [];
        $contracts = array_map(fn (Node\Name $contract) => $contract->toString(), $implements);
        $name = (string) $type->namespacedName;
        $records = in_array(self::EVENT_SOURCE, $contracts, true) || in_array(self::RAISES_EVENTS, $traits, true);
        $recordMakers = $this->recordMakersOf($type, $name);
        $methods = [];

        foreach ($type->getMethods() as $method) {
            $methods[] = $this->methodOf(MethodReceiverReader::of($name, $records, $method, $recordMakers), $method);
        }

        return [
            'type' => $name,
            'name' => (string) $type->name,
            'isTrait' => $type instanceof Stmt\Trait_,
            'records' => $records,
            'traits' => $traits,
            'touchesOwnersAt' => $this->touchesOwnersAt($type),
            'methods' => $methods,
        ];
    }

    /**
     * The static methods that answer a new row of the class: every return gives back new self or a variable given it.
     *
     * @param  Stmt\Class_|Stmt\Trait_  $type
     * @param  string  $name
     * @return list<string>
     */
    private function recordMakersOf(Stmt\Class_|Stmt\Trait_ $type, string $name): array
    {
        $makers = [];

        foreach ($type->getMethods() as $method) {
            $receivers = MethodReceiverReader::of($name, false, $method);
            $returns = NodeIndex::findInstanceOf($method->stmts ?? [], Stmt\Return_::class);

            $repliesNewRecords = $returns !== [] && array_all(
                $returns,
                fn (Stmt\Return_ $return) => $return->expr !== null
                    && $receivers->receiverOf($return->expr)->origin->is(ReceiverOrigin::NewRecord),
            );

            if ($method->isStatic() && $repliesNewRecords) {
                $makers[] = $method->name->toString();
            }
        }

        return $makers;
    }

    /**
     * The line of the model's non-empty $touches, which saves its owners whenever it saves.
     */
    private function touchesOwnersAt(Stmt\Class_|Stmt\Trait_ $type): int|null
    {
        foreach ($type->getProperties() as $property) {
            foreach ($property->props as $declared) {
                $touches = $declared->name->toString() === 'touches'
                    && $declared->default instanceof Expr\Array_
                    && $declared->default->items !== [];

                if ($touches) {
                    return $declared->getStartLine();
                }
            }
        }

        return null;
    }

    /**
     * @param  MethodReceiverReader  $context
     * @param  Stmt\ClassMethod  $method
     * @return Method
     */
    private function methodOf(MethodReceiverReader $context, Stmt\ClassMethod $method): array
    {
        $writes = [];
        $calls = [];
        $selfCalls = [];
        $writesSelfRecord = false;

        foreach (NodeIndex::findInstanceOf($method->stmts ?? [], Expr\CallLike::class) as $call) {
            $line = $call->getStartLine();
            $evidence = $this->evidenceOf($call);

            foreach ($this->writesOf($call, $context) as $form) {
                $writes[] = [
                    'line' => $line,
                    'form' => $form,
                    'evidence' => $evidence,
                ];
            }

            $writesSelfRecord = $writesSelfRecord || $this->writesSelfRecord($call, $context);
            $selfCall = $this->selfCallOf($call, $context);
            $other = $this->outsideCallOf($call, $context);

            if ($selfCall !== null) {
                $selfCalls[] = $selfCall;
            }

            if ($other !== null) {
                $calls[] = [
                    'line' => $line,
                    ...$other,
                    'evidence' => $evidence,
                ];
            }
        }

        return [
            'name' => $method->name->toString(),
            'static' => $method->isStatic(),
            'writesSelfRecord' => $writesSelfRecord,
            'writes' => $writes,
            'calls' => $calls,
            'selfCalls' => array_values(array_unique($selfCalls)),
        ];
    }

    /**
     * What the call writes outside its own row, as the forms the report names.
     *
     * @param  Expr\CallLike  $call
     * @param  MethodReceiverReader  $context
     * @return list<string>
     */
    private function writesOf(Expr\CallLike $call, MethodReceiverReader $context): array
    {
        return match (true) {
            $call instanceof Expr\MethodCall => $this->methodWrites($call, $context),
            $call instanceof Expr\NullsafeMethodCall => $this->methodWrites($call, $context),
            $call instanceof Expr\StaticCall => $this->staticWrites($call, $context),
            $call instanceof Expr\FuncCall => $this->functionWrites($call, $context),
            $call instanceof Expr\New_ => $this->newWrites($call),
            default => [],
        };
    }

    /**
     * @param  Expr\MethodCall|Expr\NullsafeMethodCall  $call
     * @param  MethodReceiverReader  $context
     * @return list<string>
     */
    private function methodWrites(Expr\MethodCall|Expr\NullsafeMethodCall $call, MethodReceiverReader $context): array
    {
        $method = self::methodNameOf($call);

        if ($method === null) {
            return [
                'calls a method by a dynamic name',
            ];
        }

        if ($method === 'make' && $this->takesWritingService($call)) {
            return [
                'takes a writing service from the container',
            ];
        }

        if (! in_array($method, self::WRITES, true)) {
            return [];
        }

        $receiver = $context->receiverOf($call->var);
        $class = self::shortName((string) $receiver->class);
        $isFacade = isset(self::FACADES[(string) $receiver->class]);
        $anotherRecord = ['writes another row of its class'];

        return match ($receiver->origin) {
            ReceiverOrigin::Itself => $this->selfRecordWrites($method, $context),
            ReceiverOrigin::NewRecord => $context->isStatic ? $this->selfRecordWrites($method, $context) : $anotherRecord,
            ReceiverOrigin::SelfQuery => $this->queryWrites($method, $call, $context),
            ReceiverOrigin::Relation => ['writes through a relation'],
            ReceiverOrigin::Property => ['writes the row of a related model'],
            ReceiverOrigin::SameClass => $anotherRecord,
            ReceiverOrigin::DifferentClass => ["writes a row of {$class}"],
            ReceiverOrigin::DifferentQuery => $isFacade ? [] : ["writes rows of {$class} by query"],
            ReceiverOrigin::Unknown => ['writes another row'],
        };
    }

    /**
     * @param  string  $method
     * @param  MethodReceiverReader  $context
     * @return list<string>
     */
    private function selfRecordWrites(string $method, MethodReceiverReader $context): array
    {
        if ($context->records && in_array($method, self::QUIET_WRITES, true)) {
            return [
                'writes quietly, where the capture cannot see it',
            ];
        }

        $staysOnSameRecord = in_array($method, self::SELF_RECORD_WRITES, true) || $method === 'create';

        if ($staysOnSameRecord) {
            return [];
        }

        return [
            'writes through a relation',
        ];
    }

    /**
     * @param  string  $method
     * @param  Expr\MethodCall|Expr\NullsafeMethodCall  $call
     * @param  MethodReceiverReader  $context
     * @return list<string>
     */
    private function queryWrites(
        string $method,
        Expr\MethodCall|Expr\NullsafeMethodCall $call,
        MethodReceiverReader $context,
    ): array {
        $makesRecords = $method === 'create' || $method === 'insert';
        $isNewRecord = $makesRecords && $context->isStatic && $context->isPlainQuery($call->var);

        return match (true) {
            $isNewRecord => [],
            in_array($method, self::INSERTS, true) => ['inserts rows by query'],
            in_array($method, self::FINDS_OR_CREATES, true) => ['finds or creates a row by query'],
            default => ['writes rows by query'],
        };
    }

    /**
     * @param  Expr\StaticCall  $call
     * @param  MethodReceiverReader  $context
     * @return list<string>
     */
    private function staticWrites(Expr\StaticCall $call, MethodReceiverReader $context): array
    {
        $named = self::staticCallOf($call);

        if ($named === null) {
            return [
                'calls a method by a dynamic name',
            ];
        }

        [$class, $method] = $named;

        return match (true) {
            isset(self::FACADES[$class]) => [self::FACADES[$class]],
            $context->isSameClass($class) => $this->selfStaticWrites($method, $call, $context),
            $method === 'dispatch', $method === 'dispatchSync' => ['dispatches'],
            default => [],
        };
    }

    /**
     * @param  string  $method
     * @param  Expr\StaticCall  $call
     * @param  MethodReceiverReader  $context
     * @return list<string>
     */
    private function selfStaticWrites(string $method, Expr\StaticCall $call, MethodReceiverReader $context): array
    {
        $listener = $call->args[0] ?? null;

        $isClosure = $listener instanceof Node\Arg
            && ($listener->value instanceof Expr\Closure || $listener->value instanceof Expr\ArrowFunction);

        return match (true) {
            in_array($method, self::MODEL_EVENTS, true) => $isClosure ? [] : ['registers a model observer'],
            $method === 'withoutEvents' && $context->records => ['writes quietly, where the capture cannot see it'],
            $method === 'create' => $context->isStatic ? [] : ['writes another row of its class'],
            in_array($method, self::WRITES, true) => ['writes rows by query'],
            default => [],
        };
    }

    /**
     * @param  Expr\FuncCall  $call
     * @param  MethodReceiverReader  $context
     * @return list<string>
     */
    private function functionWrites(Expr\FuncCall $call, MethodReceiverReader $context): array
    {
        $variable = $call->name instanceof Expr\Variable && is_string($call->name->name) ? $call->name->name : null;

        if ($variable !== null && $context->isLocalFunction($variable)) {
            return [];
        }

        if (! $call->name instanceof Node\Name) {
            return [
                'calls an unknown callable',
            ];
        }

        $function = $call->name->toLowerString();
        $takesService = in_array($function, ['app', 'resolve'], true) && $this->namesWritingService($call->args);

        return match (true) {
            in_array($function, self::DISPATCH_FUNCTIONS, true) => ['dispatches'],
            in_array($function, self::FILE_FUNCTIONS, true) => ['writes a file'],
            in_array($function, self::PROCESS_FUNCTIONS, true) => ['starts a process'],
            in_array($function, self::DYNAMIC_FUNCTIONS, true) => ['calls an unknown callable'],
            $takesService => ['takes a writing service from the container'],
            default => [],
        };
    }

    /**
     * @param  Expr\New_  $call
     * @return list<string>
     */
    private function newWrites(Expr\New_ $call): array
    {
        $class = $call->class instanceof Node\Name ? $call->class->toString() : null;

        if (in_array($class, self::PROCESS_CLASSES, true)) {
            return [
                'starts a process',
            ];
        }

        return [];
    }

    /**
     * @param  Expr\MethodCall|Expr\NullsafeMethodCall  $call
     * @return bool
     */
    private function takesWritingService(Expr\MethodCall|Expr\NullsafeMethodCall $call): bool
    {
        $root = self::staticCallOf($call->var);

        return $root !== null
            && $root[0] === 'Illuminate\Container\Container'
            && $this->namesWritingService($call->args);
    }

    /**
     * @param  array<Node>  $arguments
     * @return bool
     */
    private function namesWritingService(array $arguments): bool
    {
        $first = $arguments[0] ?? null;

        if (! $first instanceof Node\Arg) {
            return false;
        }

        $value = $first->value;

        $name = match (true) {
            $value instanceof Expr\ClassConstFetch && $value->class instanceof Node\Name => $value->class->toString(),
            $value instanceof Node\Scalar\String_ => $value->value,
            default => null,
        };

        return in_array($name, self::WRITING_SERVICES, true);
    }

    /**
     * @param  Expr\CallLike  $call
     * @param  MethodReceiverReader  $context
     * @return bool
     */
    private function writesSelfRecord(Expr\CallLike $call, MethodReceiverReader $context): bool
    {
        $method = self::methodNameOf($call);
        $static = self::staticCallOf($call);
        $object = self::objectOf($call);

        if ($object !== null && in_array($method, self::WRITES, true)) {
            $origin = $context->receiverOf($object)->origin;

            return $origin->isSameSide() && $origin->isNot(ReceiverOrigin::Relation);
        }

        return $static !== null && $context->isSameClass($static[0]) && in_array($static[1], self::WRITES, true);
    }

    /**
     * The method of its own class or trait the call runs on this object or statically, if it is one.
     */
    private function selfCallOf(Expr\CallLike $call, MethodReceiverReader $context): string|null
    {
        $method = self::methodNameOf($call);
        $static = self::staticCallOf($call);
        $object = self::objectOf($call);

        if ($object !== null) {
            if ($context->receiverOf($object)->origin->is(ReceiverOrigin::Itself)) {
                return $method;
            }

            return null;
        }

        if ($static !== null && $context->isSameClass($static[0])) {
            return $static[1];
        }

        return null;
    }

    /**
     * A call of a named method on a receiver other than this object, with the receiver's class where it is known.
     *
     * @param  Expr\CallLike  $call
     * @param  MethodReceiverReader  $context
     * @return array{class: string|null, method: string}|null
     */
    private function outsideCallOf(Expr\CallLike $call, MethodReceiverReader $context): array|null
    {
        $method = self::methodNameOf($call);
        $static = self::staticCallOf($call);

        if ($static !== null) {
            if ($context->isSameClass($static[0])) {
                return null;
            }

            return [
                'class' => $static[0],
                'method' => $static[1],
            ];
        }

        $object = self::objectOf($call);

        if ($object === null || $method === null || in_array($method, self::WRITES, true)) {
            return null;
        }

        $receiver = $context->receiverOf($object);

        if ($receiver->origin->isSameSide()) {
            return null;
        }

        return [
            'class' => $receiver->class,
            'method' => $method,
        ];
    }

    /**
     * @param  Expr\CallLike  $call
     * @return string
     */
    private function evidenceOf(Expr\CallLike $call): string
    {
        $printed = self::regexReplace('/\s+/', ' ', new Standard()->prettyPrintExpr($call));

        if (strlen($printed) > 120) {
            return substr($printed, 0, 117).'...';
        }

        return $printed;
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
                    new FixtureCase('an event recording model can not write where the capture cannot see', [
                        'tests/Fixtures/ModelWrites',
                        'tests/Fixtures/Boundary/RawRows',
                    ], [
                        [
                            'type' => 'Tests\Fixtures\ModelWrites\Models\Accounts\Account',
                            'name' => 'Account',
                            'isTrait' => false,
                            'records' => false,
                            'traits' => [
                                'App\Deprecated\Models\Support\Concerns\BuildsJournalQueries',
                            ],
                            'touchesOwnersAt' => null,
                            'methods' => [
                                [
                                    'name' => 'lockedForJournal',
                                    'static' => true,
                                    'writesSelfRecord' => false,
                                    'writes' => [],
                                    'calls' => [],
                                    'selfCalls' => [
                                        'locked',
                                    ],
                                ],
                                [
                                    'name' => 'endSignInAgain',
                                    'static' => false,
                                    'writesSelfRecord' => true,
                                    'writes' => [],
                                    'calls' => [],
                                    'selfCalls' => [
                                        'save',
                                    ],
                                ],
                            ],
                        ],
                        [
                            'type' => 'Tests\Fixtures\ModelWrites\Models\Accounts\SignInAttempt',
                            'name' => 'SignInAttempt',
                            'isTrait' => false,
                            'records' => false,
                            'traits' => [],
                            'touchesOwnersAt' => null,
                            'methods' => [
                                [
                                    'name' => 'finish',
                                    'static' => false,
                                    'writesSelfRecord' => true,
                                    'writes' => [],
                                    'calls' => [
                                        [
                                            'line' => 23,
                                            'class' => 'Tests\Fixtures\ModelWrites\Models\Accounts\Account',
                                            'method' => 'endSignInAgain',
                                            'evidence' => '\Tests\Fixtures\ModelWrites\Models\Accounts\Account::lockedForJournal($this->validator->account_id)->endSignInAgain($this->validator)',
                                        ],
                                        [
                                            'line' => 23,
                                            'class' => 'Tests\Fixtures\ModelWrites\Models\Accounts\Account',
                                            'method' => 'lockedForJournal',
                                            'evidence' => '\Tests\Fixtures\ModelWrites\Models\Accounts\Account::lockedForJournal($this->validator->account_id)',
                                        ],
                                    ],
                                    'selfCalls' => [
                                        'save',
                                    ],
                                ],
                            ],
                        ],
                        [
                            'type' => 'Tests\Fixtures\ModelWrites\Models\Concerns\PrunesEveryRecord',
                            'name' => 'PrunesEveryRecord',
                            'isTrait' => true,
                            'records' => false,
                            'traits' => [],
                            'touchesOwnersAt' => null,
                            'methods' => [
                                [
                                    'name' => 'pruneEveryRecord',
                                    'static' => true,
                                    'writesSelfRecord' => true,
                                    'writes' => [
                                        [
                                            'line' => 14,
                                            'form' => 'writes rows by query',
                                            'evidence' => 'ModelWriteScan::query()->delete()',
                                        ],
                                    ],
                                    'calls' => [],
                                    'selfCalls' => [
                                        'query',
                                    ],
                                ],
                            ],
                        ],
                        [
                            'type' => 'Tests\Fixtures\ModelWrites\Models\ForeignWriterChanged',
                            'name' => 'ForeignWriterChanged',
                            'isTrait' => false,
                            'records' => false,
                            'traits' => [],
                            'touchesOwnersAt' => null,
                            'methods' => [],
                        ],
                        [
                            'type' => 'Tests\Fixtures\ModelWrites\Models\SelfRecordWriter',
                            'name' => 'SelfRecordWriter',
                            'isTrait' => false,
                            'records' => false,
                            'traits' => [],
                            'touchesOwnersAt' => null,
                            'methods' => [
                                [
                                    'name' => 'create',
                                    'static' => true,
                                    'writesSelfRecord' => true,
                                    'writes' => [],
                                    'calls' => [],
                                    'selfCalls' => [],
                                ],
                                [
                                    'name' => 'createByQuery',
                                    'static' => true,
                                    'writesSelfRecord' => true,
                                    'writes' => [],
                                    'calls' => [],
                                    'selfCalls' => [
                                        'query',
                                    ],
                                ],
                                [
                                    'name' => 'createThroughMethod',
                                    'static' => true,
                                    'writesSelfRecord' => true,
                                    'writes' => [],
                                    'calls' => [],
                                    'selfCalls' => [
                                        'draft',
                                    ],
                                ],
                                [
                                    'name' => 'rename',
                                    'static' => false,
                                    'writesSelfRecord' => true,
                                    'writes' => [],
                                    'calls' => [],
                                    'selfCalls' => [
                                        'save',
                                    ],
                                ],
                                [
                                    'name' => 'renameThroughAlias',
                                    'static' => false,
                                    'writesSelfRecord' => true,
                                    'writes' => [],
                                    'calls' => [],
                                    'selfCalls' => [
                                        'save',
                                    ],
                                ],
                                [
                                    'name' => 'fillAndSave',
                                    'static' => false,
                                    'writesSelfRecord' => true,
                                    'writes' => [],
                                    'calls' => [],
                                    'selfCalls' => [
                                        'save',
                                        'fill',
                                    ],
                                ],
                                [
                                    'name' => 'countVisit',
                                    'static' => false,
                                    'writesSelfRecord' => true,
                                    'writes' => [],
                                    'calls' => [],
                                    'selfCalls' => [
                                        'increment',
                                    ],
                                ],
                                [
                                    'name' => 'forget',
                                    'static' => false,
                                    'writesSelfRecord' => true,
                                    'writes' => [],
                                    'calls' => [],
                                    'selfCalls' => [
                                        'delete',
                                    ],
                                ],
                                [
                                    'name' => 'draft',
                                    'static' => true,
                                    'writesSelfRecord' => false,
                                    'writes' => [],
                                    'calls' => [],
                                    'selfCalls' => [],
                                ],
                            ],
                        ],
                        [
                            'type' => 'Tests\Fixtures\ModelWrites\Recording\RecordingWriter',
                            'name' => 'RecordingWriter',
                            'isTrait' => false,
                            'records' => true,
                            'traits' => [
                                'App\Deprecated\Records\Concerns\RaisesEvents',
                            ],
                            'touchesOwnersAt' => null,
                            'methods' => [
                                [
                                    'name' => 'rename',
                                    'static' => false,
                                    'writesSelfRecord' => true,
                                    'writes' => [],
                                    'calls' => [],
                                    'selfCalls' => [
                                        'save',
                                    ],
                                ],
                                [
                                    'name' => 'renameQuietly',
                                    'static' => false,
                                    'writesSelfRecord' => true,
                                    'writes' => [
                                        [
                                            'line' => 29,
                                            'form' => 'writes quietly, where the capture cannot see it',
                                            'evidence' => '$this->validator->saveQuietly()',
                                        ],
                                    ],
                                    'calls' => [],
                                    'selfCalls' => [
                                        'saveQuietly',
                                    ],
                                ],
                                [
                                    'name' => 'countVisit',
                                    'static' => false,
                                    'writesSelfRecord' => true,
                                    'writes' => [
                                        [
                                            'line' => 34,
                                            'form' => 'writes quietly, where the capture cannot see it',
                                            'evidence' => '$this->validator->increment(\'times\')',
                                        ],
                                    ],
                                    'calls' => [],
                                    'selfCalls' => [
                                        'increment',
                                    ],
                                ],
                                [
                                    'name' => 'insertOnce',
                                    'static' => true,
                                    'writesSelfRecord' => true,
                                    'writes' => [
                                        [
                                            'line' => 39,
                                            'form' => 'inserts rows by query',
                                            'evidence' => 'ModelWriteScan::query()->insertOrIgnore([\'key\' => $key])',
                                        ],
                                    ],
                                    'calls' => [],
                                    'selfCalls' => [
                                        'query',
                                    ],
                                ],
                            ],
                        ],
                        [
                            'type' => 'Tests\Fixtures\Boundary\RawRows\ForeignWriter',
                            'name' => 'ForeignWriter',
                            'isTrait' => false,
                            'records' => false,
                            'traits' => [
                                'Tests\Fixtures\ModelWrites\Models\Concerns\PrunesEveryRecord',
                            ],
                            'touchesOwnersAt' => null,
                            'methods' => [
                                [
                                    'name' => 'renameOldest',
                                    'static' => true,
                                    'writesSelfRecord' => false,
                                    'writes' => [
                                        [
                                            'line' => 31,
                                            'form' => 'writes another row of its class',
                                            'evidence' => '$oldest->save()',
                                        ],
                                    ],
                                    'calls' => [],
                                    'selfCalls' => [
                                        'query',
                                    ],
                                ],
                                [
                                    'name' => 'closeChildren',
                                    'static' => false,
                                    'writesSelfRecord' => false,
                                    'writes' => [
                                        [
                                            'line' => 36,
                                            'form' => 'writes through a relation',
                                            'evidence' => '$this->validator->children()->update([\'closed\' => true])',
                                        ],
                                    ],
                                    'calls' => [],
                                    'selfCalls' => [
                                        'children',
                                    ],
                                ],
                                [
                                    'name' => 'tag',
                                    'static' => false,
                                    'writesSelfRecord' => false,
                                    'writes' => [
                                        [
                                            'line' => 44,
                                            'form' => 'writes through a relation',
                                            'evidence' => '$this->validator->tags()->attach($ids)',
                                        ],
                                    ],
                                    'calls' => [],
                                    'selfCalls' => [
                                        'tags',
                                    ],
                                ],
                                [
                                    'name' => 'forgetClosed',
                                    'static' => true,
                                    'writesSelfRecord' => true,
                                    'writes' => [
                                        [
                                            'line' => 49,
                                            'form' => 'writes rows by query',
                                            'evidence' => 'ModelWriteScan::query()->where(\'closed\', true)->delete()',
                                        ],
                                    ],
                                    'calls' => [],
                                    'selfCalls' => [
                                        'query',
                                    ],
                                ],
                                [
                                    'name' => 'logDirectly',
                                    'static' => false,
                                    'writesSelfRecord' => false,
                                    'writes' => [
                                        [
                                            'line' => 54,
                                            'form' => 'writes the database directly',
                                            'evidence' => '\Illuminate\Support\Facades\DB::table(\'logs\')',
                                        ],
                                    ],
                                    'calls' => [
                                        [
                                            'line' => 54,
                                            'class' => 'Illuminate\Support\Facades\DB',
                                            'method' => 'table',
                                            'evidence' => '\Illuminate\Support\Facades\DB::table(\'logs\')',
                                        ],
                                    ],
                                    'selfCalls' => [],
                                ],
                                [
                                    'name' => 'addChild',
                                    'static' => false,
                                    'writesSelfRecord' => false,
                                    'writes' => [],
                                    'calls' => [
                                        [
                                            'line' => 59,
                                            'class' => 'Tests\Fixtures\ModelWrites\Models\SelfRecordWriter',
                                            'method' => 'create',
                                            'evidence' => '\Tests\Fixtures\ModelWrites\Models\SelfRecordWriter::create(\'child\')',
                                        ],
                                    ],
                                    'selfCalls' => [],
                                ],
                                [
                                    'name' => 'announce',
                                    'static' => false,
                                    'writesSelfRecord' => false,
                                    'writes' => [
                                        [
                                            'line' => 64,
                                            'form' => 'takes a writing service from the container',
                                            'evidence' => '\Illuminate\Container\Container::getInstance()->make(\Illuminate\Contracts\Events\Dispatcher::class)',
                                        ],
                                    ],
                                    'calls' => [
                                        [
                                            'line' => 64,
                                            'class' => 'Illuminate\Container\Container',
                                            'method' => 'dispatch',
                                            'evidence' => '\Illuminate\Container\Container::getInstance()->make(\Illuminate\Contracts\Events\Dispatcher::class)->dispatch(new \T...',
                                        ],
                                        [
                                            'line' => 64,
                                            'class' => 'Illuminate\Container\Container',
                                            'method' => 'make',
                                            'evidence' => '\Illuminate\Container\Container::getInstance()->make(\Illuminate\Contracts\Events\Dispatcher::class)',
                                        ],
                                        [
                                            'line' => 64,
                                            'class' => 'Illuminate\Container\Container',
                                            'method' => 'getInstance',
                                            'evidence' => '\Illuminate\Container\Container::getInstance()',
                                        ],
                                    ],
                                    'selfCalls' => [],
                                ],
                                [
                                    'name' => 'announceByMethod',
                                    'static' => false,
                                    'writesSelfRecord' => false,
                                    'writes' => [
                                        [
                                            'line' => 69,
                                            'form' => 'dispatches',
                                            'evidence' => 'event(new \Tests\Fixtures\ModelWrites\Models\ForeignWriterChanged())',
                                        ],
                                    ],
                                    'calls' => [],
                                    'selfCalls' => [],
                                ],
                                [
                                    'name' => 'callByName',
                                    'static' => false,
                                    'writesSelfRecord' => false,
                                    'writes' => [
                                        [
                                            'line' => 74,
                                            'form' => 'calls a method by a dynamic name',
                                            'evidence' => '$this->validator->{$method}()',
                                        ],
                                    ],
                                    'calls' => [],
                                    'selfCalls' => [],
                                ],
                                [
                                    'name' => 'export',
                                    'static' => false,
                                    'writesSelfRecord' => false,
                                    'writes' => [],
                                    'calls' => [],
                                    'selfCalls' => [
                                        'runExport',
                                    ],
                                ],
                                [
                                    'name' => 'children',
                                    'static' => false,
                                    'writesSelfRecord' => false,
                                    'writes' => [],
                                    'calls' => [],
                                    'selfCalls' => [
                                        'hasMany',
                                    ],
                                ],
                                [
                                    'name' => 'tags',
                                    'static' => false,
                                    'writesSelfRecord' => false,
                                    'writes' => [],
                                    'calls' => [],
                                    'selfCalls' => [
                                        'belongsToMany',
                                    ],
                                ],
                                [
                                    'name' => 'runExport',
                                    'static' => false,
                                    'writesSelfRecord' => false,
                                    'writes' => [
                                        [
                                            'line' => 100,
                                            'form' => 'starts a process',
                                            'evidence' => 'new \Symfony\Component\Process\Process([\'true\'])',
                                        ],
                                    ],
                                    'calls' => [
                                        [
                                            'line' => 100,
                                            'class' => 'Symfony\Component\Process\Process',
                                            'method' => 'run',
                                            'evidence' => '(new \Symfony\Component\Process\Process([\'true\']))->run()',
                                        ],
                                    ],
                                    'selfCalls' => [],
                                ],
                            ],
                        ],
                        [
                            'type' => 'Tests\Fixtures\Boundary\RawRows\OwnershipQuery',
                            'name' => 'OwnershipQuery',
                            'isTrait' => false,
                            'records' => false,
                            'traits' => [],
                            'touchesOwnersAt' => null,
                            'methods' => [
                                [
                                    'name' => 'queries',
                                    'static' => false,
                                    'writesSelfRecord' => false,
                                    'writes' => [
                                        [
                                            'line' => 20,
                                            'form' => 'writes the database directly',
                                            'evidence' => '\Illuminate\Support\Facades\DB::table(\'plans as p\')',
                                        ],
                                        [
                                            'line' => 21,
                                            'form' => 'writes the database directly',
                                            'evidence' => '\Illuminate\Support\Facades\DB::table(\'messages\')',
                                        ],
                                        [
                                            'line' => 22,
                                            'form' => 'writes the database directly',
                                            'evidence' => '\Illuminate\Support\Facades\DB::table(\'users\')',
                                        ],
                                        [
                                            'line' => 23,
                                            'form' => 'writes the database directly',
                                            'evidence' => '\Illuminate\Support\Facades\DB::table(\'links\')',
                                        ],
                                        [
                                            'line' => 24,
                                            'form' => 'writes the database directly',
                                            'evidence' => '\Illuminate\Support\Facades\DB::table($name)',
                                        ],
                                        [
                                            'line' => 25,
                                            'form' => 'writes the database directly',
                                            'evidence' => '\Illuminate\Support\Facades\DB::table(ModelWriteScan::TABLE)',
                                        ],
                                        [
                                            'line' => 26,
                                            'form' => 'writes the database directly',
                                            'evidence' => '\Illuminate\Support\Facades\DB::table(\'plans\')',
                                        ],
                                        [
                                            'line' => 26,
                                            'form' => 'writes the database directly',
                                            'evidence' => '\Illuminate\Support\Facades\DB::table(\'plans\')',
                                        ],
                                        [
                                            'line' => 27,
                                            'form' => 'writes the database directly',
                                            'evidence' => '\Illuminate\Support\Facades\DB::table(\'plans\')',
                                        ],
                                        [
                                            'line' => 27,
                                            'form' => 'writes the database directly',
                                            'evidence' => '\Illuminate\Support\Facades\DB::table(\'messages\')',
                                        ],
                                        [
                                            'line' => 28,
                                            'form' => 'writes the database directly',
                                            'evidence' => '\Illuminate\Support\Facades\DB::query()',
                                        ],
                                    ],
                                    'calls' => [
                                        [
                                            'line' => 20,
                                            'class' => 'Illuminate\Support\Facades\DB',
                                            'method' => 'join',
                                            'evidence' => '\Illuminate\Support\Facades\DB::table(\'plans as p\')->join(\'tasks as t\', \'t.id\', \'=\', \'p.task_id\')',
                                        ],
                                        [
                                            'line' => 20,
                                            'class' => 'Illuminate\Support\Facades\DB',
                                            'method' => 'table',
                                            'evidence' => '\Illuminate\Support\Facades\DB::table(\'plans as p\')',
                                        ],
                                        [
                                            'line' => 21,
                                            'class' => 'Illuminate\Support\Facades\DB',
                                            'method' => 'table',
                                            'evidence' => '\Illuminate\Support\Facades\DB::table(\'messages\')',
                                        ],
                                        [
                                            'line' => 22,
                                            'class' => 'Illuminate\Support\Facades\DB',
                                            'method' => 'table',
                                            'evidence' => '\Illuminate\Support\Facades\DB::table(\'users\')',
                                        ],
                                        [
                                            'line' => 23,
                                            'class' => 'Illuminate\Support\Facades\DB',
                                            'method' => 'table',
                                            'evidence' => '\Illuminate\Support\Facades\DB::table(\'links\')',
                                        ],
                                        [
                                            'line' => 24,
                                            'class' => 'Illuminate\Support\Facades\DB',
                                            'method' => 'table',
                                            'evidence' => '\Illuminate\Support\Facades\DB::table($name)',
                                        ],
                                        [
                                            'line' => 25,
                                            'class' => 'Illuminate\Support\Facades\DB',
                                            'method' => 'table',
                                            'evidence' => '\Illuminate\Support\Facades\DB::table(ModelWriteScan::TABLE)',
                                        ],
                                        [
                                            'line' => 26,
                                            'class' => 'Illuminate\Support\Facades\DB',
                                            'method' => 'joinSub',
                                            'evidence' => '\Illuminate\Support\Facades\DB::table(\'plans\')->joinSub(\Illuminate\Support\Facades\DB::table(\'plans\'), \'latest_plans...',
                                        ],
                                        [
                                            'line' => 26,
                                            'class' => 'Illuminate\Support\Facades\DB',
                                            'method' => 'table',
                                            'evidence' => '\Illuminate\Support\Facades\DB::table(\'plans\')',
                                        ],
                                        [
                                            'line' => 26,
                                            'class' => 'Illuminate\Support\Facades\DB',
                                            'method' => 'table',
                                            'evidence' => '\Illuminate\Support\Facades\DB::table(\'plans\')',
                                        ],
                                        [
                                            'line' => 27,
                                            'class' => 'Illuminate\Support\Facades\DB',
                                            'method' => 'joinSub',
                                            'evidence' => '\Illuminate\Support\Facades\DB::table(\'plans\')->joinSub(\Illuminate\Support\Facades\DB::table(\'messages\'), \'notes\', \'...',
                                        ],
                                        [
                                            'line' => 27,
                                            'class' => 'Illuminate\Support\Facades\DB',
                                            'method' => 'table',
                                            'evidence' => '\Illuminate\Support\Facades\DB::table(\'plans\')',
                                        ],
                                        [
                                            'line' => 27,
                                            'class' => 'Illuminate\Support\Facades\DB',
                                            'method' => 'table',
                                            'evidence' => '\Illuminate\Support\Facades\DB::table(\'messages\')',
                                        ],
                                        [
                                            'line' => 28,
                                            'class' => 'Illuminate\Support\Facades\DB',
                                            'method' => 'from',
                                            'evidence' => '\Illuminate\Support\Facades\DB::query()->from(fn(\Illuminate\Database\Query\Builder $query) => $query->from(\'plans\'),...',
                                        ],
                                        [
                                            'line' => 28,
                                            'class' => 'Illuminate\Support\Facades\DB',
                                            'method' => 'query',
                                            'evidence' => '\Illuminate\Support\Facades\DB::query()',
                                        ],
                                        [
                                            'line' => 28,
                                            'class' => 'Illuminate\Database\Query\Builder',
                                            'method' => 'from',
                                            'evidence' => '$query->from(\'plans\')',
                                        ],
                                        [
                                            'line' => 29,
                                            'class' => null,
                                            'method' => 'join',
                                            'evidence' => 'collect([\'your tasks are done\'])->join(\', \')',
                                        ],
                                    ],
                                    'selfCalls' => [],
                                ],
                            ],
                        ],
                        [
                            'type' => 'Tests\Fixtures\Boundary\RawRows\PlantedQuery',
                            'name' => 'PlantedQuery',
                            'isTrait' => false,
                            'records' => false,
                            'traits' => [],
                            'touchesOwnersAt' => null,
                            'methods' => [
                                [
                                    'name' => 'run',
                                    'static' => false,
                                    'writesSelfRecord' => false,
                                    'writes' => [
                                        [
                                            'line' => 18,
                                            'form' => 'writes the database directly',
                                            'evidence' => '\Illuminate\Support\Facades\DB::table(\'tasks\')',
                                        ],
                                        [
                                            'line' => 19,
                                            'form' => 'writes the database directly',
                                            'evidence' => '\Illuminate\Support\Facades\DB::select(\'select * from plans\')',
                                        ],
                                        [
                                            'line' => 20,
                                            'form' => 'writes another row',
                                            'evidence' => '$connection->table(\'rules\')->delete()',
                                        ],
                                        [
                                            'line' => 24,
                                            'form' => 'writes the database directly',
                                            'evidence' => '\Illuminate\Support\Facades\DB::statement(\'ALTER TABLE tasks ADD CONSTRAINT tasks_number_positive CHECK (number > 0)\')',
                                        ],
                                        [
                                            'line' => 25,
                                            'form' => 'writes the database directly',
                                            'evidence' => '\Illuminate\Support\Facades\DB::transaction(fn() => null)',
                                        ],
                                    ],
                                    'calls' => [
                                        [
                                            'line' => 18,
                                            'class' => 'Illuminate\Support\Facades\DB',
                                            'method' => 'get',
                                            'evidence' => '\Illuminate\Support\Facades\DB::table(\'tasks\')->get()',
                                        ],
                                        [
                                            'line' => 18,
                                            'class' => 'Illuminate\Support\Facades\DB',
                                            'method' => 'table',
                                            'evidence' => '\Illuminate\Support\Facades\DB::table(\'tasks\')',
                                        ],
                                        [
                                            'line' => 19,
                                            'class' => 'Illuminate\Support\Facades\DB',
                                            'method' => 'select',
                                            'evidence' => '\Illuminate\Support\Facades\DB::select(\'select * from plans\')',
                                        ],
                                        [
                                            'line' => 20,
                                            'class' => 'Illuminate\Database\ConnectionInterface',
                                            'method' => 'table',
                                            'evidence' => '$connection->table(\'rules\')',
                                        ],
                                        [
                                            'line' => 21,
                                            'class' => 'Illuminate\Database\Query\Builder',
                                            'method' => 'get',
                                            'evidence' => '$query->select(\'id\')->from(\'tasks\')->get()',
                                        ],
                                        [
                                            'line' => 21,
                                            'class' => 'Illuminate\Database\Query\Builder',
                                            'method' => 'from',
                                            'evidence' => '$query->select(\'id\')->from(\'tasks\')',
                                        ],
                                        [
                                            'line' => 21,
                                            'class' => 'Illuminate\Database\Query\Builder',
                                            'method' => 'select',
                                            'evidence' => '$query->select(\'id\')',
                                        ],
                                        [
                                            'line' => 22,
                                            'class' => 'Illuminate\Database\Query\Builder',
                                            'method' => 'get',
                                            'evidence' => '$query->join(\'phases\', \'phases.plan_id\', \'=\', \'plans.id\')->get()',
                                        ],
                                        [
                                            'line' => 22,
                                            'class' => 'Illuminate\Database\Query\Builder',
                                            'method' => 'join',
                                            'evidence' => '$query->join(\'phases\', \'phases.plan_id\', \'=\', \'plans.id\')',
                                        ],
                                        [
                                            'line' => 23,
                                            'class' => null,
                                            'method' => 'join',
                                            'evidence' => 'collect([\'a\', \'b\'])->join(\', \')',
                                        ],
                                        [
                                            'line' => 24,
                                            'class' => 'Illuminate\Support\Facades\DB',
                                            'method' => 'statement',
                                            'evidence' => '\Illuminate\Support\Facades\DB::statement(\'ALTER TABLE tasks ADD CONSTRAINT tasks_number_positive CHECK (number > 0)\')',
                                        ],
                                        [
                                            'line' => 25,
                                            'class' => 'Illuminate\Support\Facades\DB',
                                            'method' => 'transaction',
                                            'evidence' => '\Illuminate\Support\Facades\DB::transaction(fn() => null)',
                                        ],
                                    ],
                                    'selfCalls' => [],
                                ],
                            ],
                        ],
                    ]),
                ];
            }
        };
    }
}
