<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Models;

use Illuminate\Support\Str;
use Override;
use PhpParser\Comment\Doc;
use PhpParser\Modifiers;
use PhpParser\Node\DeclareItem;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\Int_;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Declare_;
use PhpParser\Node\Stmt\Namespace_;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tools\Refactoring\PHP\Support\ArgumentReceiver;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Fixes what ChangeEventValidator finds: a change that raises its model's general <Model>Updated raises an event of
 * its own, written beside the general one and extending it. Each line of --list names the change and its event:
 * "<Model>::<method> <Event>", such as "Project::changeDocker ProjectDockerChanged"; a change the list does not name is
 * left. Run as php tools/refactor change-events --list=<file> [--apply].
 */
final class ChangeEventWriter extends RefactorTool implements ArgumentReceiver
{
    /**
     * The methods that change the record as a whole, whose event is the general one.
     */
    private const array GENERAL_CHANGES = [
        'updateWith',
        'create',
    ];

    /**
     * @param  array<string, string>  $events  the event of each change, by "<Model>::<method>"
     */
    public function __construct(private readonly array $events = []) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function fromArguments(array $arguments): static
    {
        $events = [];

        foreach ($arguments as $line) {
            $parts = explode(' ', Str::squish($line));

            if (count($parts) === 2) {
                $events[$parts[0]] = $parts[1];
            }
        }

        return new self($events);
    }

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->raiseOwnEvents(...),
        ];
    }

    /**
     * Swaps each listed change's general event for its own, and writes the event classes it needs.
     */
    private function raiseOwnEvents(CodebaseTree $tree): void
    {
        $written = [];

        foreach ($tree->files(['Updated(']) as $file) {
            foreach ($file->nodesOf(Class_::class) as $model) {
                $name = $model->name?->toString();

                foreach ($model->getMethods() as $method) {
                    $event = $this->events["{$name}::{$method->name}"] ?? null;
                    $isListed = $event !== null && ! in_array($method->name->toString(), self::GENERAL_CHANGES, true);

                    if ($isListed) {
                        self::swapRaises($tree, $file, $method, "{$name}Updated", $event, $written);
                    }
                }
            }
        }
    }

    /**
     * Puts the event in place of the general one in each raise of the method, and writes it once.
     *
     * @param  CodebaseTree  $tree
     * @param  TreeFile  $file
     * @param  ClassMethod  $method
     * @param  string  $general
     * @param  string  $event
     * @param  array<string, true>  $written
     */
    private static function swapRaises(
        CodebaseTree $tree,
        TreeFile $file,
        ClassMethod $method,
        string $general,
        string $event,
        array &$written,
    ): void {
        foreach (TreeFile::findIn($method->stmts ?? [], self::isRaise(...)) as $call) {
            $created = $call instanceof MethodCall ? $call->args[0]->value ?? null : null;
            $isGeneral = $created instanceof New_ && $created->class instanceof Name && $created->class->getLast() === $general;

            if (! $isGeneral) {
                continue;
            }

            $generalClass = CodebaseTree::resolvedNameOf($created->class);
            $eventClass = substr($generalClass, 0, (int) strrpos($generalClass, '\\') + 1).$event;

            if (self::isOtherEvent($tree, $eventClass, $general)) {
                continue;
            }
            $created->class = new Name($event);

            $file->import($eventClass);
            $file->markChanged();

            if (! isset($written[$eventClass])) {
                self::writeEvent($tree, $generalClass, $eventClass);

                $written[$eventClass] = true;
            }
        }
    }

    /**
     * Whether an event of the name exists already and does not extend the general one, so it says something else.
     */
    private static function isOtherEvent(CodebaseTree $tree, string $eventClass, string $general): bool
    {
        $existing = $tree->declaringFileOf($eventClass)?->nodesOf(Class_::class)[0] ?? null;

        return $existing instanceof Class_ && $existing->extends?->getLast() !== $general;
    }

    /**
     * Whether the node is a call of raise.
     */
    private static function isRaise(mixed $node): bool
    {
        return $node instanceof MethodCall && $node->name instanceof Identifier && $node->name->toString() === 'raise';
    }

    /**
     * Writes the event beside the general one, extending it, and opens the general one to be extended.
     */
    private static function writeEvent(CodebaseTree $tree, string $generalClass, string $eventClass): void
    {
        $generalFile = $tree->declaringFileOf($generalClass);
        $general = $generalFile?->nodesOf(Class_::class)[0] ?? null;

        if ($generalFile === null || ! $general instanceof Class_ || $tree->declaringFileOf($eventClass) !== null) {
            return;
        }

        $general->flags &= ~Modifiers::FINAL;

        $generalFile->markChanged();

        $short = substr($eventClass, (int) strrpos($eventClass, '\\') + 1);
        $words = strtolower((string) preg_replace('/(?<!^)[A-Z]/', ' $0', $short));
        $class = new Class_($short, [
            'flags' => Modifiers::FINAL | ($general->flags & Modifiers::READONLY),
            'extends' => new Name($general->name?->toString() ?? $short),
        ]);
        $class->setDocComment(new Doc("/**\n * Raised when the {$words}.\n */"));
        $namespace = substr($eventClass, 0, (int) strrpos($eventClass, '\\'));
        $path = dirname($generalFile->path).'/'.$short.'.php';
        $strict = new Declare_([
            new DeclareItem('strict_types', new Int_(1)),
        ]);

        $tree->addFile($path, [
            $strict,
            new Namespace_(new Name($namespace), [
                $class,
            ]),
        ]);
    }

    // ----------[ Tests ]----------

    /**
     * Its fixtures.
     */
    #[Override]
    public static function tests(): RefactorToolTestCase
    {
        return new class extends RefactorToolTestCase
        {
            /**
             * @return list<ToolFixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new ToolFixtureCase(
                        'a listed change raises its own event, which extends the general one',
                        new ChangeEventWriter([
                            'Lamp::dim' => 'LampDimmed',
                        ]),
                        [
                            'tests/Fixtures/RefactorTools/ChangeEvents/Lamp.php',
                            'tests/Fixtures/RefactorTools/ChangeEvents/LampUpdated.php',
                        ],
                    ),
                ];
            }
        };
    }
}
