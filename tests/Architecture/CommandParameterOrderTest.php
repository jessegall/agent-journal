<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\CommandParameterOrder;
use Tests\Architecture\Support\CommandParameterRewriter;
use Tests\Fixtures\CommandParameterOrder\StartRunCommand;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Support\TimeLimits\TimeLimit;

final class CommandParameterOrderTest extends TestCase
{
    private const string FIXTURES = 'tests/Fixtures/CommandParameterOrder/';

    #[TimeLimit(seconds: 30, reason: 'Reads every command declaration through the scan cache.')]
    public function test_commands_group_their_constructor_parameters(): void
    {
        $folders = [app_path(), ...DomainFileReader::domainCode()];
        $findings = ArchitectureTester::findingsInFolders(CommandParameterOrder::class, $folders);
        $this->assertNoResults(
            array_filter($findings),
            'Order command parameters with tools/refactoring/command-parameters.php.',
        );
    }

    public function test_the_scan_and_rewriter_share_the_same_parameter_order(): void
    {
        $path = base_path(self::FIXTURES.'StartRunCommand.php');
        $scan = new CommandParameterOrder();
        $this->assertSame([StartRunCommand::class], ArchitectureTester::findings($scan, [$path]));

        $file = ParsedFile::fromPath($path);
        $constructors = CommandParameterOrder::unorderedConstructors($file);
        $rewriter = new CommandParameterRewriter($constructors);
        $ordered = ParsedFile::fromCode($path, $rewriter->rewrite($file, $constructors));

        $this->assertSame([], $scan->collect($ordered));

        $class = NodeIndex::findFirstInstanceOf($ordered->statements, Class_::class);
        $parameters = $class?->getMethod('__construct')->params ?? [];
        $this->assertSame(
            ['agentId', 'accountId', 'start', 'name', 'shouldNotify'],
            array_map(static fn (Param $parameter) => $parameter->var instanceof Variable
                ? $parameter->var->name
                : null, $parameters),
        );
    }

    public function test_rewriting_positional_and_named_calls_preserves_argument_values_and_order(): void
    {
        $declaration = ParsedFile::fromPath(base_path(self::FIXTURES.'StartRunCommand.php'));
        $rewriter = new CommandParameterRewriter(CommandParameterOrder::unorderedConstructors($declaration));
        $calls = ParsedFile::fromPath(base_path(self::FIXTURES.'StartRunCalls.php'));
        $rewritten = ParsedFile::fromCode($calls->path, $rewriter->rewrite($calls, []));

        $this->assertSame([
            [[null, 'agent'], ['start', '$start'], ['accountId', 'account'], ['name', 'first'], ['shouldNotify', 'true']],
            [[null, 'agent'], ['start', '$start'], ['accountId', 'account'], ['name', 'second']],
            [['start', '$start'], ['agentId', 'agent'], ['name', 'third'], ['accountId', 'account']],
        ], self::argumentsOf($rewritten));
    }

    /**
     * @return list<list<array{string|null, string}>>
     */
    private static function argumentsOf(ParsedFile $file): array
    {
        $calls = [];

        foreach (NodeIndex::findInstanceOf($file->statements, New_::class) as $call) {
            $arguments = [];

            foreach ($call->getArgs() as $argument) {
                $start = $argument->value->getStartFilePos();
                $expression = substr($file->code, $start, $argument->value->getEndFilePos() - $start + 1);
                $arguments[] = [$argument->name?->toString(), trim($expression, "'")];
            }

            $calls[] = $arguments;
        }

        return $calls;
    }
}
