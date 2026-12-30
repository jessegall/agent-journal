<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Architecture;

use App\Engine\States\Contracts\StateBuilder;
use App\Engine\States\Models\ActorFrame;
use Override;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Only a state pushes another state: outside the States folders no class builds a state or puts one on the stack of an
 * actor. Each fault is "line<TAB>what it does".
 *
 * @extends CodeValidator<string>
 */
final readonly class StatePushValidator extends CodeValidator
{
    private const array BUILDERS = [StateBuilder::class, \App\Engine\States\StateBuilder::class];

    private const array PUSHES = ['pushAllOn', 'pushAllUnder'];

    /**
     * The folders of the states and of the engine that keeps their stacks.
     */
    private const string STATE_FOLDERS = '~^(?:app/Engine/States/|(?:domain/(?:Core/)?[^/]+/src|tests/Fixtures/.+)/States/|src/States/)~';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'state-pushes:3';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $path = DomainFileReader::pathInOwner($file->path);

        if (self::regexMatch(self::STATE_FOLDERS, $path) === 1) {
            return [];
        }

        $faults = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Name::class) as $name) {
            if (in_array($name->toString(), self::BUILDERS, true)) {
                $faults[$name->getStartLine()] = "{$name->getStartLine()}\tbuilds a state";
            }
        }

        foreach (NodeIndex::findInstanceOf($file->statements, StaticCall::class) as $call) {
            if (self::isPush($call)) {
                $faults[$call->getStartLine()] = "{$call->getStartLine()}\tpushes a state";
            }
        }

        ksort($faults);

        return array_values($faults);
    }

    /**
     * Whether the call puts a frame on the stack of an actor.
     */
    private static function isPush(StaticCall $call): bool
    {
        return $call->class instanceof Name && $call->class->toString() === ActorFrame::class
            && $call->name instanceof Identifier && in_array($call->name->name, self::PUSHES, true);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Only a state pushes another state: raise an event, and let the root state of your domain push the state.';
    }

    // ----------[ Tests ]----------

    /**
     * {@inheritDoc}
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
                    new FixtureCase('a listener that builds a state and one that puts a frame on a stack are found', [
                        'tests/Fixtures/Architecture/StatePushes/PushesState.php',
                    ], ["8\tbuilds a state", "18\tbuilds a state", "22\tpushes a state"]),
                    new FixtureCase('a state that builds the state it pushes is fine', [
                        'tests/Fixtures/Architecture/StatePushes/States/PushesChild.php',
                    ], []),
                ];
            }
        };
    }
}
