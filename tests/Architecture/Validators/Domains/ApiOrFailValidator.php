<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Domains;

use Override;
use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\ApiOrFailReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\Domains\ApiOrFailWriter;

/**
 * An Option read of another domain's API that the caller refuses only as missing, where the read's OrFail sibling
 * says the same, as findOrFail does beside find. Each fault is "line<TAB>Api::readOrFail".
 *
 * @extends CodeValidator<string>
 */
final readonly class ApiOrFailValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'api-or-fails:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            foreach (ApiOrFailReader::readsIn($class) as $read) {
                $api = substr($read->apiClass, (int) strrpos($read->apiClass, '\\') + 1);

                $faults[] = "{$read->call->getStartLine()}\t{$api}::{$read->siblingName()}";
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
        return 'Read another domain\'s record that must be there through its API\'s OrFail sibling, '
            .'$this->agents->forActorOrFail($actor): php tools/refactor api-or-fails --apply';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new ApiOrFailWriter();
    }

    // ----------[ Tests ]----------

    /**
     * Its fixtures.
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
                        'an API read refused only as missing is found; one refused in the caller\'s own words is not',
                        [
                            'tests/Fixtures/ApiOrFails',
                        ],
                        [
                            "16\tLampsApi::forRoomOrFail",
                        ],
                        [],
                    ),
                ];
            }
        };
    }
}
