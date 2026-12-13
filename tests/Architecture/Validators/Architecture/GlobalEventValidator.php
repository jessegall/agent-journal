<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Architecture;

use Illuminate\Support\Facades\Event;
use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * An event sent at once through the global event() or the Event facade, where a model raises it: an event sent at once
 * goes out even when the change that made it is rolled back. Each fault is "line<TAB>call".
 *
 * @extends CodeValidator<string>
 */
final readonly class GlobalEventValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'global-event:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function paths(): array
    {
        return [
            base_path('app'),
            base_path('domain'),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        if (str_contains($file->path, '/tests/') && ! str_contains($file->path, '/tests/Fixtures/')) {
            return [];
        }

        $faults = [];

        foreach (NodeIndex::find($file->statements, self::isGlobalEvent(...)) as $call) {
            $faults[] = "{$call->getStartLine()}\tevent()";
        }

        foreach (NodeIndex::find($file->statements, self::isFacadeDispatch(...)) as $call) {
            $faults[] = "{$call->getStartLine()}\tEvent::dispatch()";
        }

        return $faults;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Raise the event on the model ($this->raise(...), from the EventRaiser interface and the RaisesEvents '
            .'trait), so it is sent after the command commits.';
    }

    /**
     * Whether the node calls the global event().
     */
    private static function isGlobalEvent(Node $node): bool
    {
        return $node instanceof FuncCall && $node->name instanceof Name && $node->name->getLast() === 'event';
    }

    /**
     * Whether the node dispatches through the Event facade.
     */
    private static function isFacadeDispatch(Node $node): bool
    {
        return $node instanceof StaticCall
            && $node->class instanceof Name
            && $node->class->toString() === Event::class
            && $node->name instanceof Identifier
            && $node->name->name === 'dispatch';
    }

    // ----------[ Tests ]----------

    /**
     * Both ways to send an event at once are found.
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
                    new FixtureCase(
                        'event() and the Event facade are found; raise() is not',
                        [
                            'tests/Fixtures/GlobalEvents',
                        ],
                        [
                            "18\tevent()",
                            "19\tEvent::dispatch()",
                        ],
                    ),
                ];
            }
        };
    }
}
