<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Domains;

use Override;
use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\DomainDependencyReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\Domains\RequiredCoreDomainWriter;

/**
 * A domain that names a core domain under optional in its dependencies(): a core domain always runs, so it is required.
 * Each fault is "line<TAB>Domain lists Core as optional".
 *
 * @extends CodeValidator<string>
 */
final readonly class OptionalCoreDomainValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'optional-core-domain:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            if (! DomainDependencyReader::isDomain($class)) {
                continue;
            }

            foreach (DomainDependencyReader::optionalOf($class) as $optional) {
                $name = DomainDependencyReader::classNamedBy($optional);

                if (self::isCore($name)) {
                    $faults[] = "{$optional->getStartLine()}\t{$class->name} lists ".class_basename($name).' as optional';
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
        return 'A core domain always runs: list it under required, never optional. Move them all with '
            .'php tools/refactor core-domains-required --apply';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new RequiredCoreDomainWriter();
    }

    /**
     * Whether the class is the domain class of a core domain.
     */
    public static function isCore(string $className): bool
    {
        return self::regexMatch('/(?:^|\\\\)Domain\\\\Core\\\\/', $className) === 1;
    }

    // ----------[ Tests ]----------

    /**
     * A core domain listed as optional is found, and another optional domain is not.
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
                        'a core domain under optional is found, and any other optional domain is not',
                        [
                            'tests/Fixtures/OptionalCoreDomains',
                        ],
                        [
                            "17\tLanternsDomain lists WicksDomain as optional",
                        ],
                    ),
                ];
            }
        };
    }
}
