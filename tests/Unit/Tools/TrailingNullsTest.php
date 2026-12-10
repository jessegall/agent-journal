<?php

declare(strict_types=1);

namespace Tests\Unit\Tools;

use Illuminate\Container\Container;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Param;
use PhpParser\NodeFinder;
use PhpParser\ParserFactory;
use PHPUnit\Framework\TestCase;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\Committer;
use Tools\Refactoring\PHP\Tools\TrailingNulls;

/**
 * The trailing-nulls tool on one shared tree: its first step defaults the last nullable parameter, its second drops the
 * nulls callers then no longer need to pass, and a call that unpacks its arguments keeps them; nothing is written.
 */
final class TrailingNullsTest extends TestCase
{
    private const string FIXTURE = __DIR__.'/../../Fixtures/RefactorTools/Lamp.php';

    public function test_the_default_comes_first_and_then_the_nulls_callers_passed_go(): void
    {
        $path = (string) realpath(self::FIXTURE);
        $tree = new CodebaseTree([$path]);

        new TrailingNulls()->run($tree, new Committer(false), new Container());

        $file = $tree->touchedFiles()[0];
        $statements = new ParserFactory()->createForNewestSupportedVersion()->parse($file->committedCode()) ?? [];
        $finder = new NodeFinder();
        $parameters = $finder->findInstanceOf($statements, Param::class);
        $calls = $finder->findInstanceOf($statements, MethodCall::class);
        $defaulted = array_map(static fn (Param $parameter) => $parameter->default !== null, $parameters);
        $argumentCounts = array_map(static fn (MethodCall $call) => count($call->args), $calls);

        $this->assertSame([false, true, false], $defaulted);
        $this->assertSame([1, 1, 2], $argumentCounts);
        $this->assertSame((string) file_get_contents($path), $file->code);
    }
}
