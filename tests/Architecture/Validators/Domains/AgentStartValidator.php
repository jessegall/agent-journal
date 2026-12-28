<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Domains;

use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Commands\StartAgent\StartAgentCommand;
use Domain\Core\Agents\Models\Agent;
use Domain\Terminals\Models\MachineAgent;
use Domain\Terminals\Models\TerminalChat;
use Illuminate\Support\Str;
use Override;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Finds a second way to start an agent: only the one command makes an agent for work and hands it to the driver of its
 * place, and only such a driver binds it to a terminal or a machine. Each fact is "line<TAB>what it does".
 *
 * @extends CodeValidator<string>
 */
final readonly class AgentStartValidator extends CodeValidator
{
    /**
     * What makes, starts or binds an agent, with the classes that may do it.
     */
    private const array STARTS = [
        Agent::class.'::create' => ['CreateAgentHandler', 'StartAgentHandler'],
        CreateAgentCommand::class => ['StartAgentHandler'],
        StartAgentCommand::class => ['AgentsApi', 'InboxTurnRunner', 'ObserveNativeAgentHandler'],
        TerminalChat::class.'::create' => ['TerminalStartDriver', 'HeadlessStartDriver', 'MachineCopyStarter'],
        MachineAgent::class.'::create' => ['MachineCopyStarter'],
    ];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'agent-starts:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function paths(): array
    {
        return [base_path('domain')];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        if (! str_contains($file->path, '/src/')) {
            return [];
        }

        $starts = [];

        foreach (NodeIndex::findInstanceOf($file->statements, StaticCall::class) as $call) {
            if ($call->class instanceof Name && $call->name instanceof Identifier) {
                $starts["{$call->class->toString()}::{$call->name->toString()}"][] = $call->getStartLine();
            }
        }

        foreach (NodeIndex::findInstanceOf($file->statements, New_::class) as $made) {
            if ($made->class instanceof Name) {
                $starts[$made->class->toString()][] = $made->getStartLine();
            }
        }

        $facts = [];

        foreach (array_intersect_key($starts, self::STARTS) as $start => $lines) {
            foreach ($lines as $line) {
                $facts[] = "{$line}\t{$start}";
            }
        }

        return $facts;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function validate(array $facts): array
    {
        $faults = [];

        foreach ($facts as $path => $starts) {
            $file = Str::after($path, base_path().'/');

            foreach ($starts as $start) {
                [$line, $what] = explode("\t", $start);

                if (! in_array(basename($path, '.php'), self::STARTS[$what], true)) {
                    $faults[] = "{$file}:{$line}\t".class_basename($what);
                }
            }
        }

        return $faults;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'One command starts an agent: call AgentsApi::start or AgentsApi::resume with the place where it runs. Is it a '
            .'new kind of place? Give it an AgentPlace and an AgentStartDriver of your own.';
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
                    new FixtureCase(
                        'only the one command makes an agent, starts it and binds it to its place',
                        [
                            'tests/Fixtures/AgentStarts/src/SecondStarter.php',
                            'tests/Fixtures/AgentStarts/src/StartAgentHandler.php',
                        ],
                        [
                            'tests/Fixtures/AgentStarts/src/SecondStarter.php:36	TerminalChat::create',
                            'tests/Fixtures/AgentStarts/src/SecondStarter.php:31	CreateAgentCommand',
                            'tests/Fixtures/AgentStarts/src/SecondStarter.php:33	StartAgentCommand',
                        ],
                    ),
                ];
            }
        };
    }
}
