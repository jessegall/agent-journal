<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Tools\ResolverConstructors;

/** @extends ArchitectureValidator<string> */
final readonly class ResolverRelationshipScan extends ArchitectureValidator
{
    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'resolver-relationship';
    }

    public function codeFiles(): array
    {
        return [__DIR__.'/ResolverRelationshipLayout.php', __DIR__.'/ResolverRelationshipRead.php'];
    }

    public function collect(ParsedFile $file): array
    {
        if (ResolverRelationshipLayout::loaded($file) === $file->code) {
            return [];
        }

        return ['Load the single relationship on the resolver and read the related property.'];
    }

    // ----------[ Tests ]----------

    /**
     * The rule's own tests.
     */
    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            public function fixtures(): array
            {
                return [new FixtureCase('a single relationship moves into load and the redundant parameter is removed', ['tests/Fixtures/ResolverRelationships/ReadSessionHandler.php'], ['Load the single relationship on the resolver and read the related property.'])];
            }

            public function test_the_tool_leaves_the_fixture_with_nothing_to_find(): void
            {
                $fixture = 'tests/Fixtures/ResolverRelationships';

                $found = self::findingsAfterTool(new ResolverConstructors(), ResolverRelationshipScan::class, [$fixture]);

                $this->assertSame([], $found);
            }
        };
    }
}
