<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Infrastructure;

use Override;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Identifier;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Only DockerService has the client make a container or a volume, as it gives each the installation label and the cap
 * on its log. Each fault is "<file>:<line>: <method>".
 *
 * @extends CodeValidator<string>
 */
final readonly class DockerCreationValidator extends CodeValidator
{
    private const array CREATING = ['createContainer', 'createVolume'];

    private const string MAKER = 'app/Engine/Docker/DockerService.php';

    // ----------[ Rule ]----------

    #[Override]
    public function key(): string
    {
        return 'docker-creation:1';
    }

    #[Override]
    public function collect(ParsedFile $file): array
    {
        $path = substr($file->path, strlen(base_path()) + 1);
        $faults = [];

        if ($path === self::MAKER) {
            return $faults;
        }

        foreach (NodeIndex::findInstanceOf($file->statements, MethodCall::class) as $call) {
            if ($call->name instanceof Identifier && in_array($call->name->toString(), self::CREATING, true)) {
                $faults[] = "{$path}:{$call->getStartLine()}: {$call->name->toString()}";
            }
        }

        return $faults;
    }

    #[Override]
    public function message(): string
    {
        return 'Make containers and volumes through DockerService, which gives them the installation label and the cap.';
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
                $class = 'tests/Fixtures/Architecture/DockerMarks/MakesItsOwnContainer.php';

                return [
                    new FixtureCase('a class that has the client make a container or volume is caught', [$class], [
                        "{$class}:17: createContainer",
                        "{$class}:18: createVolume",
                    ]),
                ];
            }
        };
    }
}
