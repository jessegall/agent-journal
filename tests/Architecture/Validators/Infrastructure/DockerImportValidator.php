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
 * Agents and sessions never reach Docker: a class of App\Agents or App\Sessions that imports from App\Docker is found.
 * Each fault is "line<TAB>import".
 *
 * @extends CodeValidator<string>
 */
final readonly class DockerImportValidator extends CodeValidator
{
    /**
     * The docker namespace.
     */
    private const string DOCKER_NAMESPACE = 'App\\Docker\\';

    // ----------[ Rule ]----------

    #[Override]
    public function key(): string
    {
        return 'docker-imports:1';
    }

    #[Override]
    public function paths(): array
    {
        return [
            base_path('app/Agents'),
            base_path('app/Sessions'),
        ];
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
        return 'A turn runs and stops through its driver: import nothing from App\Docker in Agents or Sessions.';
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
                    ], ['7	imports App\Docker\Contracts\DockerApi']),
                ];
            }
        };
    }
}
