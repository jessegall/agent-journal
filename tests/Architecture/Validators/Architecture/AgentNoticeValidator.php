<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Architecture;

use Domain\Core\Agents\Commands\HoldAgentNotice\HoldAgentNoticeCommand;
use Domain\Core\Agents\Commands\StartWithNotice\StartWithNoticeCommand;
use Domain\Core\Agents\Events\AgentNoticeHeld;
use Override;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Name;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Only a state gives an agent a line, by yielding it: the commands that keep a line and the event that says one is kept
 * are made in one place each. Each fault is "path:line<TAB>what it makes".
 *
 * @extends CodeValidator<string>
 */
final readonly class AgentNoticeValidator extends CodeValidator
{
    /**
     * What gives an agent a line, each with the files that may make it.
     */
    private const array MADE_IN = [
        HoldAgentNoticeCommand::class => ['domain/Core/Agents/src/Support/AgentLines.php'],
        StartWithNoticeCommand::class => ['domain/Core/Agents/src/Support/AgentLines.php'],
        AgentNoticeHeld::class => [
            'domain/Core/Agents/src/Commands/HoldAgentNotice/HoldAgentNoticeHandler.php',
            'domain/Core/Agents/src/Commands/StartWithNotice/StartWithNoticeHandler.php',
        ],
    ];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'agent-notices:3';
    }

    /**
     * Each command or event that gives a line and is made in a file that may not make it.
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        // A package may stand outside the project, and keeps its whole path, which a finding is told apart by.
        $path = str_starts_with($file->path, base_path().'/') ? substr($file->path, strlen(base_path()) + 1) : $file->path;

        $made = [
            ...NodeIndex::findInstanceOf($file->statements, New_::class),
            ...NodeIndex::findInstanceOf($file->statements, StaticCall::class),
        ];

        $faults = [];

        foreach ($made as $node) {
            if (! $node->class instanceof Name) {
                continue;
            }

            $class = $node->class->toString();

            if (isset(self::MADE_IN[$class]) && ! in_array($path, self::MADE_IN[$class], true)) {
                $faults[] = "{$path}:{$node->getStartLine()}\t".class_basename($class);
            }
        }

        return $faults;
    }

    /**
     * The places of every file together.
     *
     * @param  array<string, list<string>>  $facts
     * @return list<string>
     */
    #[Override]
    public function validate(array $facts): array
    {
        return array_merge([], ...array_values($facts));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Only a state tells an agent something: raise an event, let the root state of your domain take it with '
            .'#[ForActor], and yield a WakeLine there, which also starts an idle agent, or a HeldLine for its next step.';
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
                    new FixtureCase('a listener that gives a line is found, in every way; a state that yields it is fine', [
                        'tests/Fixtures/Architecture/AgentNotices',
                    ], [
                        "tests/Fixtures/Architecture/AgentNotices/GivesLine.php:22\tHoldAgentNoticeCommand",
                        "tests/Fixtures/Architecture/AgentNotices/GivesLine.php:23\tStartWithNoticeCommand",
                        "tests/Fixtures/Architecture/AgentNotices/GivesLine.php:25\tAgentNoticeHeld",
                    ]),
                ];
            }
        };
    }
}
