<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Models;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\FunctionLike;
use PhpParser\Node\Stmt;
use PhpParser\Node\Stmt\Case_;
use PhpParser\Node\Stmt\Catch_;
use PhpParser\Node\Stmt\Do_;
use PhpParser\Node\Stmt\Else_;
use PhpParser\Node\Stmt\ElseIf_;
use PhpParser\Node\Stmt\Expression;
use PhpParser\Node\Stmt\Finally_;
use PhpParser\Node\Stmt\For_;
use PhpParser\Node\Stmt\Foreach_;
use PhpParser\Node\Stmt\If_;
use PhpParser\Node\Stmt\Namespace_;
use PhpParser\Node\Stmt\TryCatch;
use PhpParser\Node\Stmt\While_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\ModelCallList;
use Tests\Fixtures\ModelCreateThenRead\Track;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Finds a discarded model creation followed by a static read of that model in the same statement block.
 *
 * @extends CodeValidator<string>
 */
final readonly class ModelCreateThenReadScan extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'model-create-then-read';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        if (! str_contains($file->code, '::')) {
            return [];
        }

        $faults = self::faultsIn($file->statements);
        $blocks = NodeIndex::find($file->statements, static fn (Node $node) => self::statementsOf($node) !== []);

        foreach ($blocks as $block) {
            array_push($faults, ...self::faultsIn(self::statementsOf($block)));
        }

        return $faults;
    }

    /**
     * @param  Node  $node
     * @return list<Stmt>
     */
    private static function statementsOf(Node $node): array
    {
        return array_values(match (true) {
            $node instanceof FunctionLike => $node->getStmts() ?? [],
            $node instanceof If_, $node instanceof ElseIf_, $node instanceof Else_,
            $node instanceof For_, $node instanceof Foreach_, $node instanceof While_, $node instanceof Do_,
            $node instanceof TryCatch, $node instanceof Catch_, $node instanceof Finally_,
            $node instanceof Case_, $node instanceof Namespace_ => $node->stmts ?? [],
            default => [],
        });
    }

    /**
     * @param  list<Node>  $statements
     * @return list<string>
     */
    private static function faultsIn(array $statements): array
    {
        $created = [];
        $faults = [];

        foreach ($statements as $statement) {
            foreach (NodeIndex::findInstanceOf([$statement], StaticCall::class) as $call) {
                if (self::statementOf($call) !== $statement || ! ModelCallList::isRead($call)) {
                    continue;
                }

                $model = ModelCallList::modelOf($call);

                if ($model !== null && isset($created[$model])) {
                    foreach ($created[$model] as $creation) {
                        $faults[] = $creation->getStartLine().':'.class_basename($model);
                    }

                    unset($created[$model]);
                }
            }

            if ($statement instanceof Expression && $statement->expr instanceof StaticCall) {
                $call = $statement->expr;
                $model = ModelCallList::modelOf($call);

                if ($model !== null && ModelCallList::isConstructor($call)) {
                    $created[$model][] = $call;
                }
            }
        }

        return $faults;
    }

    /**
     * @param  Node  $node
     * @return Stmt|null
     */
    private static function statementOf(Node $node): Stmt|null
    {
        $parent = $node->getAttribute('parent');

        while ($parent instanceof Node && ! $parent instanceof Stmt) {
            $parent = $parent->getAttribute('parent');
        }

        if ($parent instanceof Stmt) {
            return $parent;
        }

        return null;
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
                    new FixtureCase('it finds the discarded creation before reading the same model', ['tests/Fixtures/ModelCreateThenRead/TrackWriter.php'], [
                        '13:'.class_basename(Track::class),
                    ]),
                ];
            }
        };
    }
}
