<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Agents\Models\AgentStackRecord;
use App\Agents\States\Delivery\StateEventDelivery;
use App\Deprecated\Bus\Contracts\StatePushOwner;
use App\Deprecated\Bus\EventUnitLifecycle;
use App\Deprecated\Bus\Results\ResultWork;
use App\Deprecated\Drivers\Hooks\Pipes\Answer\SaveCall;
use App\Deprecated\Providers\HooksServiceProvider;
use App\Deprecated\Sessions\Commands\OpenSessionStack\OpenSessionStackHandler;
use App\Deprecated\States\AddressedStackPush;
use App\Deprecated\States\AgentStack;
use App\Deprecated\States\Contracts\Work\StackEditor;
use App\Deprecated\States\Contracts\Work\UserStack as UserStackContract;
use App\Deprecated\States\Engine\Concerns\PushesStates;
use App\Deprecated\States\Engine\EngineStackPusher;
use App\Deprecated\States\Engine\StatePush;
use App\Deprecated\States\StackStatePushService;
use App\Deprecated\States\UserStack;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Deprecated\Support\ScanCache\DomainFileReader;
use Tests\Deprecated\Support\ScanCache\NodeIndex;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

/**
 * @extends ArchitectureValidator<string>
 */
final readonly class StatePushScan extends ArchitectureValidator
{
    private const array WRITERS = [
        AgentStack::class => ['withStateOnTop', 'withLiveFrameLifted'],
        AgentStackRecord::class => ['create', 'saveFrames'],
        AddressedStackPush::class => ['push'],
        EngineStackPusher::class => ['push', 'keepValues'],
        StackEditor::class => ['pushOverReplyState'],
        StatePush::class => ['push', 'prepare', 'settle', 'persist'],
        StatePushOwner::class => ['prepare', 'persistNext'],
        StackStatePushService::class => ['prepare', 'persistNext'],
        UserStack::class => ['push'],
        UserStackContract::class => ['push'],
    ];

    private const array ENGINE = [
        AddressedStackPush::class => ['push'],
        AgentStack::class => ['reply'],
        EngineStackPusher::class => ['push', 'keepValues'],
        EventUnitLifecycle::class => ['finish', 'bringToQuiet', 'pushes'],
        HooksServiceProvider::class => ['register'],
        ResultWork::class => ['prepareNextPush', 'persistNextPreparedPush'],
        SaveCall::class => ['handle'],
        OpenSessionStackHandler::class => ['handle', 'pushInitialChildren'],
        PushesStates::class => ['prepareStatePush', 'settleStatePush', 'persistStack'],
        StackStatePushService::class => ['prepare', 'persistNext'],
        StateEventDelivery::class => ['evaluate', 'pushWork', 'recover'],
        StatePush::class => ['push', 'prepare', 'settle', 'persist'],
        UserStack::class => ['push'],
    ];

    private DeclaredTypeReader $types;

    // ----------[ Rule ]----------

    public function __construct()
    {
        $this->types = new DeclaredTypeReader(self::replyTypes(...));
    }

    public function key(): string
    {
        return 'state-pushes-5';
    }

    public function collect(ParsedFile $file): array
    {
        $findings = [];

        foreach (NodeIndex::find($file->statements, self::isCall(...)) as $call) {
            if (! $call instanceof Expr\MethodCall && ! $call instanceof Expr\NullsafeMethodCall
                && ! $call instanceof Expr\StaticCall && ! $call instanceof Expr\FuncCall) {
                continue;
            }

            $finding = $this->finding($call);

            if ($finding !== null) {
                $findings[] = $finding;
            }
        }

        return $findings;
    }

    private static function isCall(Node $node): bool
    {
        return $node instanceof Expr\MethodCall || $node instanceof Expr\NullsafeMethodCall
            || $node instanceof Expr\StaticCall || $node instanceof Expr\FuncCall;
    }

    private function finding(Expr\MethodCall|Expr\NullsafeMethodCall|Expr\StaticCall|Expr\FuncCall $call): string|null
    {
        $owner = DeclaredTypeReader::enclosing($call, Stmt\ClassLike::class);
        $method = DeclaredTypeReader::enclosing($call, Stmt\ClassMethod::class);
        $class = $owner?->namespacedName?->toString();
        $caller = $method?->name->toString();

        if ($class !== null && in_array($caller, self::ENGINE[$class] ?? [], true)) {
            return null;
        }

        $write = $this->writerCalled($call, $class) ?? $this->capabilityPassed($call);

        return $write === null ? null : $call->getStartLine().": {$class}::{$caller} calls {$write}";
    }

    private function writerCalled(
        Expr\MethodCall|Expr\NullsafeMethodCall|Expr\StaticCall|Expr\FuncCall $call,
        string|null $class = null,
    ): string|null {
        if (! $call->name instanceof Identifier || $call instanceof Expr\FuncCall) {
            return null;
        }

        $method = $call->name->toString();
        $receivers = $call instanceof Expr\StaticCall
            ? ($call->class instanceof Name ? [$call->class->toString()] : $this->types->typesOf($call->class))
            : $this->receiversOf($call->var, $class);

        foreach ($receivers as $receiver) {
            if (in_array($method, self::WRITERS[$receiver] ?? [], true)) {
                return "{$receiver}::{$method}";
            }
        }

        return null;
    }

    private function capabilityPassed(Expr\MethodCall|Expr\NullsafeMethodCall|Expr\StaticCall|Expr\FuncCall $call): string|null
    {
        if ($call->isFirstClassCallable()) {
            return null;
        }

        foreach ($call->getArgs() as $argument) {
            $types = $this->types->typesOf($argument->value);

            foreach ($types as $type) {
                if (isset(self::WRITERS[$type]) && ! in_array($type, [AgentStack::class, AgentStackRecord::class], true)) {
                    return "with the {$type} writing capability";
                }
            }
        }

        return null;
    }

    /**
     * @return list<string>
     */
    private function receiversOf(Expr $receiver, string|null $class = null): array
    {
        if ($receiver instanceof Expr\Variable && $receiver->name === 'this' && $class !== null) {
            return [$class];
        }

        return $this->types->typesOf($receiver);
    }

    /**
     * @param  list<string>  $receivers
     * @return list<string>|null
     */
    private static function replyTypes(array $receivers, string $method): array|null
    {
        if (in_array(AgentStack::class, $receivers, true) && $method === 'withoutexposedinactive') {
            return [AgentStack::class];
        }

        return null;
    }

    // ----------[ Tests ]----------

    /**
     * The rule's own tests.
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
                return [new FixtureCase('a non state stack push is found and stack machinery passes', ['tests/Deprecated/Fixtures/StatePushes/WritesStack.php'], ['22: Tests\Fixtures\StatePushes\WritesStack::start calls App\Deprecated\Bus\Contracts\StatePushOwner::prepare', '23: Tests\Fixtures\StatePushes\WritesStack::start calls App\Deprecated\Bus\Contracts\StatePushOwner::persistNext', '37: Tests\Fixtures\StatePushes\WritesStack::store calls App\Agents\Models\AgentStackRecord::create', '42: Tests\Fixtures\StatePushes\WritesStack::edit calls App\Deprecated\States\AgentStack::withStateOnTop', '47: Tests\Fixtures\StatePushes\WritesStack::handOff calls with the App\Deprecated\Bus\Contracts\StatePushOwner writing capability'])];
            }

            public function test_states_and_stack_machinery_state_location(): void
            {
                $findings = [];

                foreach (ArchitectureTester::findingsInFolders(StatePushScan::class, [app_path(), ...DomainFileReader::domainCode()]) as $file => $lines) {
                    foreach ($lines as $finding) {
                        $findings[] = "{$file}:{$finding}";
                    }
                }

                $this->assertNoResults($findings);
            }

            public function test_a_non_state_stack_push_is_found_and_stack_machinery_passes(): void
            {
                $fixture = base_path('tests/Deprecated/Fixtures/StatePushes/WritesStack.php');
                $engine = app_path('States/Engine/StatePush.php');

                $findings = ArchitectureTester::findingsByFile(StatePushScan::class, [$fixture, $engine]);
                $reported = implode("\n", $findings[$fixture]);

                $this->assertCount(5, $findings[$fixture]);
                $this->assertStringContainsString('::prepare', $reported);
                $this->assertStringContainsString('::persistNext', $reported);
                $this->assertStringContainsString('::create', $reported);
                $this->assertStringContainsString('::withStateOnTop', $reported);
                $this->assertStringContainsString('capability', $reported);
                $this->assertSame([], $findings[$engine]);
            }
        };
    }
}
