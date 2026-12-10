<?php

declare(strict_types=1);

namespace Tests\Unit\Tools;

use Illuminate\Container\Container;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt;
use PhpParser\NodeFinder;
use PhpParser\ParserFactory;
use PHPUnit\Framework\TestCase;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\Committer;
use Tools\Refactoring\PHP\Tools\CommandParameters;

/**
 * The command-parameters tool on one shared tree: a command's promoted parameters are grouped, and a call that passed
 * them by position names them where their place moved; nothing is written.
 */
final class CommandParametersTest extends TestCase
{
    private const string FIXTURES = __DIR__.'/../../Fixtures/CommandParameterOrder/';

    public function test_the_parameters_are_ordered_and_the_calls_keep_their_values(): void
    {
        $command = (string) realpath(self::FIXTURES.'StartRunCommand.php');
        $calls = (string) realpath(self::FIXTURES.'StartRunCalls.php');
        $tree = new CodebaseTree([$command, $calls]);

        new CommandParameters()->run($tree, new Committer(false), new Container());

        $codes = [];

        foreach ($tree->touchedFiles() as $file) {
            $codes[basename($file->path)] = $this->parsed($file->committedCode());
        }

        $names = array_map(
            static fn (Param $parameter) => $parameter->var instanceof Variable ? $parameter->var->name : null,
            new NodeFinder()->findInstanceOf($codes['StartRunCommand.php'], Param::class),
        );
        $arguments = array_map(
            static fn (New_ $call) => array_map(static fn ($argument) => $argument->name?->toString(), $call->getArgs()),
            new NodeFinder()->findInstanceOf($codes['StartRunCalls.php'], New_::class),
        );

        $this->assertSame(['agentId', 'accountId', 'start', 'name', 'shouldNotify'], $names);
        $this->assertSame([
            [null, 'start', 'accountId', 'name', 'shouldNotify'],
            [null, 'start', 'accountId', 'name'],
            ['start', 'agentId', 'name', 'accountId'],
        ], $arguments);
    }

    /**
     * @return list<Stmt>
     */
    private function parsed(string $code): array
    {
        return new ParserFactory()->createForNewestSupportedVersion()->parse($code) ?? [];
    }
}
