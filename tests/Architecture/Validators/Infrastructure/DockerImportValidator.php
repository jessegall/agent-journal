<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Infrastructure;

use Override;
use PhpParser\Node\Stmt\GroupUse;
use PhpParser\Node\Stmt\Use_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * An agent reaches Docker only through its driver: a class of Agents, of Chat or of the states that imports Docker is found.
 * Each fault is "line<TAB>import".
 *
 * @extends CodeValidator<string>
 */
final readonly class DockerImportValidator extends CodeValidator
{
    private const string DOCKER_NAMESPACE = 'App\\Engine\\Docker\\';

    // ----------[ Rule ]----------

    #[Override]
    public function key(): string
    {
        return 'docker-imports:2';
    }

    #[Override]
    public function paths(): array
    {
        return array_map(base_path(...), ['domain/Core/Agents/src', 'domain/Chat/src', 'app/Engine/States']);
    }

    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Use_::class) as $import) {
            foreach ($import->uses as $use) {
                if (str_starts_with($use->name->toString().'\\', self::DOCKER_NAMESPACE)) {
                    $faults[] = $import->getStartLine()."\timports ".$use->name->toString();
                }
            }
        }

        foreach (NodeIndex::findInstanceOf($file->statements, GroupUse::class) as $import) {
            if (str_starts_with($import->prefix->toString().'\\', self::DOCKER_NAMESPACE)) {
                $faults[] = $import->getStartLine()."\timports from ".$import->prefix->toString();
            }
        }

        return $faults;
    }

    #[Override]
    public function message(): string
    {
        return 'An agent runs and stops through its driver: Agents, Chat and the states import nothing from App\Engine\Docker.';
    }

    // ----------[ Tests ]----------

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
                    new FixtureCase('a class that imports docker is caught', [
                        'tests/Fixtures/Architecture/DockerImports',
                        'tests/Fixtures/Architecture/DockerImports/Agents/StartsContainer.php',
                    ], ['7	imports App\Engine\Docker\Contracts\DockerService']),
                ];
            }
        };
    }
}
