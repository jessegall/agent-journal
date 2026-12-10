<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Access\Contracts\Policy;
use App\Bus\Contracts\CommandMiddleware;
use App\Models\Support\Contracts\RootModel;
use App\Support\Reflection\Reflector;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Expr\Instanceof_;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\NullsafeMethodCall;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Throw_;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Expression;
use PhpParser\Node\Stmt\If_;
use PhpParser\Node\Stmt\Interface_;
use PhpParser\Node\Stmt\Return_;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Fixtures\PermissionChecks\InboxMemberPolicy;
use Tests\Fixtures\PermissionChecks\MemberPolicy;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Every hand-written permission check in a class: an access or permission enum handed to a check call, an if that asks
 * about the caller and then refuses or returns, and an assert call given the caller. PermissionChecksTest reads it.
 *
 * @extends ArchitectureValidator<array{line: int, class: string, shape: string}>
 */
final readonly class PermissionDecisionScan extends ArchitectureValidator
{
    public const string ACCESS_CHECKED = 'access-checked';

    public const string CALLER_REFUSED = 'caller-refused';

    public const string CALLER_ASSERTED = 'caller-asserted';

    public const string PERMISSION_DECIDED = 'permission-decided';

    /**
     * A method that answers whether someone may act: admits, allows, may, can, permits or grants.
     */
    private const string PERMISSION_QUESTION = '/^(admits|allows|may|can|permits|grants)([A-Z]|$)/';

    private const string PERMISSION_ENUM = '/^(AccessType|\\w*Access)$/';

    private const string VALIDATION_METHOD = '/^(is|has|can|may|allows|denies|inspect|any|none|authorize|grants|check|require|assert)/';

    private const string QUESTION_METHOD = '/^(is|has|can|may|holds|allows)([A-Z]|$)/';

    private const string ASSERT_METHOD = '/^(assert|require|authorize|ensure)/';

    private const array CALLER_TYPES = [
        'App\\Actors\\ActorReference',
        'App\\Actors\\Contracts\\Actor',
        'App\\Actors\\Contracts\\ActorIdentity',
        'App\\Actors\\Contracts\\RecipientActor',
        'App\\Actors\\Contracts\\StoredActor',
    ];

    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'permission-checks-14';
    }

    public function collect(ParsedFile $file): array
    {
        $classes = NodeIndex::findInstanceOf($file->statements, ClassLike::class);
        $findings = [];

        foreach ($classes as $class) {
            if ($class instanceof Interface_ || $class->namespacedName === null || self::isRequestMiddleware($class)) {
                continue;
            }

            $name = $class->namespacedName->toString();

            foreach ($class->getMethods() as $method) {
                $findings = [...$findings, ...self::findingsIn($method, $name)];
            }
        }

        return $findings;
    }

    /**
     * Whether the class is HTTP middleware, whose handle() takes the request and the next step: it authenticates who
     * sends the request, which is no command's permission.
     */
    private static function isRequestMiddleware(ClassLike $class): bool
    {
        $parameters = $class->getMethod('handle')->params ?? [];

        return count($parameters) === 2 && self::isTypeNamed($parameters[0]->type, 'Request')
            && self::isTypeNamed($parameters[1]->type, 'Closure');
    }

    private static function isTypeNamed(Node|null $type, string $name): bool
    {
        return $type instanceof Name && $type->getLast() === $name;
    }

    /**
     * @return list<array{line: int, class: string, shape: string}>
     */
    private static function findingsIn(ClassMethod $method, string $class): array
    {
        $statements = $method->stmts ?? [];
        $callers = self::callerNamesIn($method);
        $findings = [];

        if (self::decidesPermission($method)) {
            $findings[] = ['line' => $method->getStartLine(), 'class' => $class, 'shape' => self::PERMISSION_DECIDED];
        }

        /** @var list<MethodCall|NullsafeMethodCall|StaticCall> $calls */
        $calls = NodeIndex::find($statements, self::isCall(...));

        foreach ($calls as $call) {
            if (self::handsAccessToValidation($call, $class)) {
                $findings[] = ['line' => $call->getStartLine(), 'class' => $class, 'shape' => self::ACCESS_CHECKED];
            }

            if (self::assertsCaller($call, $callers)) {
                $findings[] = ['line' => $call->getStartLine(), 'class' => $class, 'shape' => self::CALLER_ASSERTED];
            }
        }

        foreach (NodeIndex::findInstanceOf($statements, If_::class) as $branch) {
            if (self::questionsCaller($branch->cond, $callers) && self::exitsAtOnce($branch)) {
                $findings[] = ['line' => $branch->getStartLine(), 'class' => $class, 'shape' => self::CALLER_REFUSED];
            }
        }

        return $findings;
    }

    /**
     * Whether the method is public, named as a permission question and given an actor.
     */
    private static function decidesPermission(ClassMethod $method): bool
    {
        $isQuestion = self::regexMatch(self::PERMISSION_QUESTION, $method->name->toString()) === 1;

        return $method->isPublic() && $isQuestion && array_any($method->params, self::hasCallerType(...));
    }

    private static function hasCallerType(Node\Param $parameter): bool
    {
        return self::isCallerType($parameter->type);
    }

    private static function isCall(Node $node): bool
    {
        $isCall = $node instanceof MethodCall || $node instanceof NullsafeMethodCall || $node instanceof StaticCall;

        return $isCall && ! $node->isFirstClassCallable();
    }

    /**
     * The names that hold the caller in the method: its parameters typed as an actor, and variables given an actor().
     *
     * @return list<string>
     */
    private static function callerNamesIn(ClassMethod $method): array
    {
        $names = [];

        foreach ($method->params as $parameter) {
            if ($parameter->var instanceof Variable && is_string($parameter->var->name) && self::isCallerType($parameter->type)) {
                $names[] = $parameter->var->name;
            }
        }

        foreach (NodeIndex::findInstanceOf($method->stmts ?? [], Assign::class) as $assignment) {
            if ($assignment->var instanceof Variable && is_string($assignment->var->name) && self::isActorCall($assignment->expr)) {
                $names[] = $assignment->var->name;
            }
        }

        return $names;
    }

    private static function isCallerType(Node|null $type = null): bool
    {
        return $type instanceof Name && in_array($type->toString(), self::CALLER_TYPES, true);
    }

    /**
     * Whether the node asks the command or the current-actor service who acts: $command->actor(), $this->actors->actor().
     */
    private static function isActorCall(Node $node): bool
    {
        if (! $node instanceof MethodCall || ! $node->name instanceof Identifier || $node->name->toString() !== 'actor') {
            return false;
        }

        $holder = $node->var;
        $isCommand = $holder instanceof Variable && $holder->name === 'command';
        $isActorService = $holder instanceof PropertyFetch && $holder->name instanceof Identifier && $holder->name->toString() === 'actors';

        return $node->args === [] && ($isCommand || $isActorService);
    }

    /**
     * Whether the call hands an access to a check; a page may ask the Gate, a handler never asks at all.
     *
     * @param  MethodCall|NullsafeMethodCall|StaticCall  $call
     */
    private static function handsAccessToValidation(Expr $call, string $class): bool
    {
        if (! $call->name instanceof Identifier || self::regexMatch(self::VALIDATION_METHOD, $call->name->toString()) !== 1) {
            return false;
        }

        if (self::isGateCall($call) && ! str_ends_with($class, 'Handler')) {
            return false;
        }

        foreach ($call->getArgs() as $argument) {
            if (self::isPermissionCase($argument->value)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether the call asks Laravel's Gate, which hands the question to the policy: the Gate facade, a property or
     * variable named gate, or the Gate of one user.
     *
     * @param  MethodCall|NullsafeMethodCall|StaticCall  $call
     */
    private static function isGateCall(Expr $call): bool
    {
        if ($call instanceof StaticCall) {
            return $call->class instanceof Name && $call->class->getLast() === 'Gate';
        }

        $receiver = $call->var;

        if ($receiver instanceof MethodCall && $receiver->name instanceof Identifier) {
            return $receiver->name->toString() === 'forUser';
        }

        $isGateProperty = $receiver instanceof PropertyFetch && $receiver->name instanceof Identifier
            && $receiver->name->toString() === 'gate';
        $isGateVariable = $receiver instanceof Variable && $receiver->name === 'gate';

        return $isGateProperty || $isGateVariable;
    }

    /**
     * An access case, or the Gate ability of one: AccessType::Update or AccessType::Update->ability().
     */
    private static function isPermissionCase(Expr $value): bool
    {
        if ($value instanceof MethodCall) {
            return self::isPermissionCase($value->var);
        }

        return $value instanceof ClassConstFetch && $value->class instanceof Name
            && self::regexMatch(self::PERMISSION_ENUM, $value->class->getLast()) === 1;
    }

    /**
     * @param  MethodCall|NullsafeMethodCall|StaticCall  $call
     * @param  list<string>  $callers
     */
    private static function assertsCaller(Expr $call, array $callers): bool
    {
        if (! $call->name instanceof Identifier || self::regexMatch(self::ASSERT_METHOD, $call->name->toString()) !== 1) {
            return false;
        }

        foreach ($call->getArgs() as $argument) {
            if (self::mentionsCaller($argument->value, $callers)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether the condition asks a question about the caller: a yes-or-no method called on it or given it, or instanceof.
     *
     * @param  list<string>  $callers
     */
    private static function questionsCaller(Node $condition, array $callers): bool
    {
        $question = NodeIndex::findFirst([$condition], static fn (Node $child) => self::isQuestionOfCaller($child, $callers));

        return $question !== null;
    }

    /**
     * @param  list<string>  $callers
     */
    private static function isQuestionOfCaller(Node $node, array $callers): bool
    {
        if ($node instanceof Instanceof_) {
            return self::mentionsCaller($node->expr, $callers);
        }

        $isCall = $node instanceof MethodCall || $node instanceof NullsafeMethodCall || $node instanceof StaticCall;

        if (! $isCall || $node->isFirstClassCallable() || ! self::isQuestionName($node->name)) {
            return false;
        }

        // A question put to the Gate is the policy's answer, not one written by hand.
        if (self::isGateCall($node)) {
            return false;
        }

        $receiver = $node instanceof StaticCall ? [] : [$node->var];
        $given = array_map(static fn (Arg $argument) => $argument->value, $node->getArgs());

        return array_any([...$receiver, ...$given], static fn (Node $value) => self::mentionsCaller($value, $callers));
    }

    private static function isQuestionName(Node $name): bool
    {
        return $name instanceof Identifier && self::regexMatch(self::QUESTION_METHOD, $name->toString()) === 1;
    }

    /**
     * @param  list<string>  $callers
     */
    private static function mentionsCaller(Node $node, array $callers): bool
    {
        $found = NodeIndex::findFirst([$node], static fn (Node $child) => self::isCaller($child, $callers));

        return $found !== null;
    }

    /**
     * @param  list<string>  $callers
     */
    private static function isCaller(Node $node, array $callers): bool
    {
        if (self::isActorCall($node)) {
            return true;
        }

        return $node instanceof Variable && is_string($node->name) && in_array($node->name, $callers, true);
    }

    /**
     * Whether the branch's first statement refuses or returns.
     */
    private static function exitsAtOnce(If_ $branch): bool
    {
        $first = $branch->stmts[0] ?? null;

        if ($first instanceof Return_) {
            return self::isRefusal($first->expr);
        }

        return $first instanceof Expression && $first->expr instanceof Throw_;
    }

    /**
     * Whether a return stops with a no: nothing, false, null, or a denial; a return of a value answers instead.
     */
    private static function isRefusal(Expr|null $returned = null): bool
    {
        if ($returned === null) {
            return true;
        }

        if ($returned instanceof ConstFetch) {
            return in_array(strtolower($returned->name->toString()), ['false', 'null'], true);
        }

        $isCall = $returned instanceof StaticCall || $returned instanceof MethodCall;

        return $isCall && $returned->name instanceof Identifier && str_starts_with($returned->name->toString(), 'deny');
    }

    // ----------[ Tests ]----------

    /**
     * Whether the caller may act is decided by a policy through #[Authorize], never by hand: an access or permission enum
     * asked, an if on the caller that refuses or returns, or an assert given the caller is found outside the policies,
     * authorizers and bus middleware. It fails on every place it finds.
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
                return [new FixtureCase('each shape of a hand written validation is found and a policy is not', ['tests/Fixtures/PermissionChecks'], [['line' => 18, 'class' => 'Tests\Fixtures\PermissionChecks\AccessAskingHandler', 'shape' => 'access-checked'], ['line' => 18, 'class' => 'Tests\Fixtures\PermissionChecks\CallerAssertingHandler', 'shape' => 'caller-asserted'], ['line' => 24, 'class' => 'Tests\Fixtures\PermissionChecks\CallerAssertingHandler', 'shape' => 'caller-refused'], ['line' => 18, 'class' => 'Tests\Fixtures\PermissionChecks\CallerRefusingHandler', 'shape' => 'caller-refused'], ['line' => 27, 'class' => 'Tests\Fixtures\PermissionChecks\CallerRefusingHandler', 'shape' => 'caller-refused'], ['line' => 14, 'class' => 'Tests\Fixtures\PermissionChecks\InboxAdmission', 'shape' => 'permission-decided']]), new FixtureCase('no permission validation is written by hand', ['tests/Fixtures/PermissionChecks'], [['line' => 18, 'class' => 'Tests\Fixtures\PermissionChecks\AccessAskingHandler', 'shape' => 'access-checked'], ['line' => 18, 'class' => 'Tests\Fixtures\PermissionChecks\CallerAssertingHandler', 'shape' => 'caller-asserted'], ['line' => 24, 'class' => 'Tests\Fixtures\PermissionChecks\CallerAssertingHandler', 'shape' => 'caller-refused'], ['line' => 18, 'class' => 'Tests\Fixtures\PermissionChecks\CallerRefusingHandler', 'shape' => 'caller-refused'], ['line' => 27, 'class' => 'Tests\Fixtures\PermissionChecks\CallerRefusingHandler', 'shape' => 'caller-refused'], ['line' => 14, 'class' => 'Tests\Fixtures\PermissionChecks\InboxAdmission', 'shape' => 'permission-decided']])];
            }

            private const string FIXTURES = 'tests/Fixtures/PermissionChecks';

            private const array AUTHORIZATION_CONTRACTS = [
                Policy::class,
                CommandMiddleware::class,
            ];

            public function test_a_policy_on_a_child_model_is_found_and_one_on_a_root_is_not(): void
            {
                $this->assertSame(
                    [InboxMemberPolicy::class],
                    self::childPoliciesAmong([MemberPolicy::class, InboxMemberPolicy::class]),
                );
            }

            public function test_every_policy_guards_a_root_model(): void
            {
                $this->assertNoResults(self::childPoliciesAmong(self::projectPolicies()));
            }

            /**
             * The policies among these whose model is not a root: only a root has a policy, and it covers its children.
             *
             * @param  list<class-string>  $policies
             * @return list<string>
             */
            private static function childPoliciesAmong(array $policies): array
            {
                return array_values(array_filter($policies, self::guardsChild(...)));
            }

            /**
             * @param  class-string  $policy
             */
            private static function guardsChild(string $policy): bool
            {
                return ! Reflector::extendsType($policy::model(), RootModel::class);
            }

            /**
             * Every policy class in a Policies folder of the app or a domain.
             *
             * @return list<class-string<Policy>>
             */
            private static function projectPolicies(): array
            {
                $files = [
                    ...DomainFileReader::pathsMatching(app_path('*/Policies/*.php')),
                    ...DomainFileReader::pathsMatching(base_path('domain/*/src/Policies/*.php')),
                ];
                $policies = [];

                foreach (array_map(self::classOfFile(...), $files) as $class) {
                    if (self::isPolicy($class)) {
                        $policies[] = $class;
                    }
                }

                return $policies;
            }

            private static function classOfFile(string $file): string
            {
                $relative = str_replace(base_path().'/', '', substr($file, 0, -4));
                $namespaced = preg_replace(['#^app/#', '#^domain/(\w+)/src/#'], ['App/', 'Domain/$1/'], $relative);

                return str_replace('/', '\\', (string) $namespaced);
            }

            /**
             * @phpstan-assert-if-true class-string<Policy> $class
             */
            private static function isPolicy(string $class): bool
            {
                return Reflector::exists($class) && Reflector::extendsType(
                    $class,
                    Policy::class,
                ) && ! Reflector::of($class)->isAbstract();
            }

            /**
             * @param  list<string>  $folders
             * @return list<string>
             */
            private static function validatesIn(array $folders): array
            {
                $found = [];

                foreach (ArchitectureTester::findingsInFolders(PermissionDecisionScan::class, $folders) as $findings) {
                    foreach ($findings as $finding) {
                        if (! self::isAuthorizationClass($finding['class'])) {
                            $found[] = self::entryOf($finding['class'], $finding['shape']);
                        }
                    }
                }

                sort($found);

                return $found;
            }

            /**
             * How a found check is listed: its class and its shape.
             */
            private static function entryOf(string $class, string $shape): string
            {
                return "{$class}: {$shape}";
            }

            private static function isAuthorizationClass(string $class): bool
            {
                return array_any(
                    self::AUTHORIZATION_CONTRACTS,
                    static fn (string $contract) => Reflector::extendsType($class, $contract),
                );
            }
        };
    }
}
