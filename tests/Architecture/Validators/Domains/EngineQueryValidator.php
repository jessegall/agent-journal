<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Domains;

use Illuminate\Support\Str;
use Override;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Finds a domain that reads a table of the engine by itself: it takes a front door of the engine, so a table can change
 * without a domain nobody thought of. Each fact is "line<TAB>Model".
 *
 * @extends CodeValidator<string>
 */
final readonly class EngineQueryValidator extends CodeValidator
{
    /**
     * The reads that still stand in a domain, how many in each file. The list only gets shorter.
     */
    private const array LEFT = [
        'domain/Chat/src/Http/Menus/ProcessMenuExtension.php' => 1,
        'domain/Chat/src/Http/Resolvers/ChatProcessesDataResolver.php' => 1,
        'domain/Core/Agents/src/Commands/AwaitProcess/AwaitProcessHandler.php' => 1,
        'domain/Core/Agents/src/Commands/MoveAgentsToAccount/MoveAgentsToAccountHandler.php' => 1,
        'domain/Core/Agents/src/Data/AgentReaderData.php' => 2,
        'domain/Core/Agents/src/Http/AgentAccountForm.php' => 1,
        'domain/Core/Agents/src/Http/AgentCommandGuard.php' => 2,
        'domain/Core/Agents/src/Http/Menus/AccountMenu.php' => 2,
        'domain/Core/Agents/src/Http/Pages/Setups/AccountsSetupPage.php' => 1,
        'domain/Core/Agents/src/Http/Resolvers/AccountCardsResolver.php' => 1,
        'domain/Core/Agents/src/Http/Resolvers/AccountLoginsResolver.php' => 1,
        'domain/Core/Agents/src/Http/Resolvers/AddAccountDialogDataResolver.php' => 1,
        'domain/Core/Agents/src/Http/Resolvers/ConnectedAccountsResolver.php' => 2,
        'domain/Core/Agents/src/Jobs/RemoveFolderOfDeletedAccount.php' => 1,
        'domain/Core/Agents/src/Listeners/MoveAgentsWithoutAccount.php' => 1,
        'domain/Core/Agents/src/Models/Agent.php' => 1,
        'domain/Core/Agents/src/States/WaitingState.php' => 1,
        'domain/Core/Agents/src/Support/AgentAccountAccess.php' => 1,
        'domain/Core/Agents/src/Support/AgentWorkEnder.php' => 1,
        'domain/Core/Agents/src/Turns/StartCauseReader.php' => 2,
        'domain/Projects/src/Support/UnusedVolumeFinder.php' => 1,
        'domain/Skills/src/Data/SkillReaderData.php' => 1,
        'domain/Skills/src/Http/Resolvers/SkillDetailsResolver.php' => 1,
        'domain/Terminals/src/Support/LostProcesses.php' => 3,
        'domain/Terminals/src/Support/TerminalRunStarter.php' => 1,
    ];

    /**
     * The start of the name of a method that reads a table.
     */
    private const array READS = ['query', 'find'];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'engine-queries:1';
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

        $reads = [];

        foreach (NodeIndex::findInstanceOf($file->statements, StaticCall::class) as $call) {
            if ($call->class instanceof Name && $call->name instanceof Identifier && self::isRead($call->name->toString())) {
                $class = $call->class->toString();

                if (self::isEngineModel($class)) {
                    $reads[] = "{$call->getStartLine()}\t".class_basename($class);
                }
            }
        }

        return $reads;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function validate(array $facts): array
    {
        $faults = [];

        foreach ($facts as $path => $reads) {
            $file = Str::after($path, base_path().'/');
            $allowed = self::LEFT[$file] ?? 0;

            if (count($reads) > $allowed) {
                foreach ($reads as $read) {
                    [$line, $model] = explode("\t", $read);

                    $faults[] = "{$file}:{$line} reads the table of {$model}";
                }
            }

            if (count($reads) < $allowed) {
                $faults[] = "{$file} reads fewer tables of the engine than its line in LEFT: lower it";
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
        return 'A domain reads the engine through a front door of it, such as AccountsApi or ProcessReader. Is a find or a '
            .'filter missing there? Add it. Never add a line to LEFT.';
    }

    /**
     * Whether the static method of that name reads a table.
     */
    private static function isRead(string $method): bool
    {
        return Str::startsWith($method, self::READS) || str_ends_with($method, 'Query');
    }

    /**
     * Whether the class is a model of the engine.
     */
    private static function isEngineModel(string $class): bool
    {
        return str_starts_with($class, 'App\\Engine\\') && str_contains($class, '\\Models\\');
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
                        'a domain that queries a model of the engine is found, and one that asks its front door is not',
                        ['tests/Fixtures/EngineQueries/src/AccountNames.php'],
                        [
                            'tests/Fixtures/EngineQueries/src/AccountNames.php:22 reads the table of Account',
                            'tests/Fixtures/EngineQueries/src/AccountNames.php:30 reads the table of Account',
                        ],
                    ),
                ];
            }
        };
    }
}
