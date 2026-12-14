<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Names;

use Override;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\ClassLike;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tools\Refactoring\PHP\Support\ArgumentReceiver;
use Tools\Refactoring\PHP\Support\ClassNameText;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * Renames the array keys that fill a Data class through Class::from([...]), collect or validateAndCreate, after its
 * properties were renamed: the tree says which array feeds which class, so a key of another class stays. Given as
 * lines `property Full\Class\Name old new`, from a --list file or as arguments.
 */
final class DataKeyRenamer extends RefactorTool implements ArgumentReceiver
{
    /**
     * The methods that fill a Data class from an array.
     */
    private const array FILLING_METHODS = [
        'from',
        'collect',
        'validateAndCreate',
        'optional',
    ];

    // ----------[ Steps ]----------

    /**
     * @param  array<string, array<string, string>>  $renames  class => old key => new key
     */
    public function __construct(private readonly array $renames) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function fromArguments(array $arguments): static
    {
        $words = [];

        foreach ($arguments as $argument) {
            array_push($words, ...array_values(array_filter(preg_split('/\s+/', trim($argument)) ?: [])));
        }

        $renames = [];

        foreach (array_chunk($words, 4) as $chunk) {
            if (count($chunk) === 4 && $chunk[0] === 'property') {
                $renames[ltrim($chunk[1], '\\')][$chunk[2]] = $chunk[3];
            }
        }

        return new self($renames);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->renameKeys(...),
        ];
    }

    /**
     * @param  CodebaseTree  $tree
     * @return void
     */
    private function renameKeys(CodebaseTree $tree): void
    {
        $words = array_map(ClassNameText::shortName(...), array_keys($this->renames));

        $isFilling = static fn (StaticCall $call): bool => $call->name instanceof Identifier
            && in_array($call->name->toString(), self::FILLING_METHODS, true);

        foreach ($tree->nodesOf(StaticCall::class, $words, $isFilling) as [$file, $call]) {
            $class = self::calledClass($call);

            $isRenamed = $class !== null && isset($this->renames[$class]) && ! $call->isFirstClassCallable()
                && ! str_contains($file->path, '/migrations/');

            if (! $isRenamed) {
                continue;
            }

            foreach ($call->getArgs() as $argument) {
                if ($this->renameIn($argument->value, $this->renames[$class])) {
                    $file->markChanged();
                }
            }
        }
    }

    /**
     * @param  StaticCall  $call
     * @return string|null
     */
    private static function calledClass(StaticCall $call): string|null
    {
        if (! $call->class instanceof Node\Name) {
            return null;
        }

        if (! in_array($call->class->toLowerString(), ['self', 'static'], true)) {
            return CodebaseTree::resolvedNameOf($call->class);
        }

        $node = $call->getAttribute('parent');

        while ($node instanceof Node && ! $node instanceof ClassLike) {
            $node = $node->getAttribute('parent');
        }

        if ($node instanceof ClassLike) {
            return $node->namespacedName?->toString();
        }

        return null;
    }

    /**
     * Renames the keys of an array literal, also one wrapped in a call such as array_filter([...]) or a list of such
     * arrays; answers whether it renamed any.
     *
     * @param  Expr  $value
     * @param  array<string, string>  $renamed
     * @return bool
     */
    private function renameIn(Expr $value, array $renamed): bool
    {
        if ($value instanceof FuncCall) {
            $changes = array_map(fn (Arg $argument) => $this->renameIn($argument->value, $renamed), $value->getArgs());

            return in_array(true, $changes, true);
        }

        if (! $value instanceof Array_) {
            return false;
        }

        $isChanged = false;

        foreach ($value->items as $item) {
            if ($item->key instanceof String_ && isset($renamed[$item->key->value])) {
                $item->key = new String_($renamed[$item->key->value], ['kind' => $item->key->getAttribute('kind')]);

                $isChanged = true;
            } elseif ($item->key === null && $item->value instanceof Array_) {
                $isChanged = $this->renameIn($item->value, $renamed) || $isChanged;
            }
        }

        return $isChanged;
    }

    // ----------[ Tests ]----------

    /**
     * The key of the named class's from call is renamed, while the same key in another class's call stays.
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
                $renames = ['Tests\Fixtures\RefactorTools\RenameDataKeys\Crate' => ['mass' => 'weight']];

                return [
                    new ToolFixtureCase(
                        'Only the keys of the named class are renamed, the same key of another class stays.',
                        new DataKeyRenamer($renames),
                        [
                            'tests/Fixtures/RefactorTools/RenameDataKeys/Shipment.php',
                        ],
                    ),
                ];
            }

            public function test_arguments_are_read_into_renames(): void
            {
                $class = 'Tests\Fixtures\RefactorTools\RenameDataKeys\Crate';
                $tool = DataKeyRenamer::fromArguments(["property \\{$class} mass weight", 'property Other\Thing a b']);

                $this->assertEquals(new DataKeyRenamer([
                    $class => [
                        'mass' => 'weight',
                    ],
                    'Other\Thing' => [
                        'a' => 'b',
                    ],
                ]), $tool);
            }
        };
    }
}
