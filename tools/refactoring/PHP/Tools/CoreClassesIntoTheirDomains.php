<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools;

use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Support\CoreClassUsage;
use Tests\Architecture\Support\ProjectRootList;
use Tools\Refactoring\PHP\Steps\DropUnusedImports;
use Tools\Refactoring\PHP\Steps\MoveClassesStep;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * Fixes what CoreCodeOfOneDomainTest finds: a core class only one domain uses moves into that domain, under the same
 * folders below its first one (App\Access\Dtos\OperationKey used by Scripts becomes Domain\Scripts\Dtos\OperationKey);
 * an Http class keeps Http, and a shared resolver scope lands in the domain's Resolvers\Scopes.
 */
final class CoreClassesIntoTheirDomains extends RefactorTool
{
    private const string SHARED_SCOPES = 'Support\\Resolver\\Scopes\\';

    // ----------[ Steps ]----------

    protected function steps(): array
    {
        return [
            $this->moveIntoDomains(...),
            DropUnusedImports::class,
        ];
    }

    /**
     * Each core class only one domain uses, under the tree's own root, and the class name it moves to.
     *
     * @return array<string, string>
     */
    public function movesIn(CodebaseTree $tree): array
    {
        $root = $tree->root();
        $usage = new CoreClassUsage($root, ProjectRootList::fromComposer(dirname(__DIR__, 4).'/composer.json'));
        $moves = [];

        foreach ($usage->usedByOneDomain() as $class => $domain) {
            $moves[$class] = self::domainClassOf($class, $domain);
        }

        return $moves;
    }

    private function moveIntoDomains(CodebaseTree $tree): void
    {
        $moves = $this->movesIn($tree);

        if ($moves !== []) {
            new MoveClassesStep($moves, $tree->root())($tree);
        }
    }

    /**
     * The class's place inside the domain: its folders below its first one, an Http class keeping Http.
     */
    private static function domainClassOf(string $class, string $domain): string
    {
        $inCore = substr($class, strlen('App\\'));

        if (str_starts_with($inCore, self::SHARED_SCOPES)) {
            return "Domain\\{$domain}\\Resolvers\\Scopes\\".substr($inCore, strlen(self::SHARED_SCOPES));
        }

        $parts = explode('\\', $inCore);
        $below = $parts[0] === 'Http' ? $parts : array_slice($parts, 1);

        return "Domain\\{$domain}\\".implode('\\', $below);
    }

    // ----------[ Tests ]----------

    /**
     * On a small project of fixtures, a core class only one domain uses is moved into that domain, an Http class keeps
     * Http and a shared scope lands in Resolvers\Scopes; a class two domains use or none uses stays.
     */
    public static function tests(): RefactorToolTestCase
    {
        return new class extends RefactorToolTestCase
        {
            private const string ROOT = 'tests/Fixtures/RefactorTools/CoreClassesIntoTheirDomains';

            public function test_a_core_class_only_one_domain_uses_moves_into_that_domain(): void
            {
                $tree = new CodebaseTree([], base_path(self::ROOT));

                $moves = new CoreClassesIntoTheirDomains()->movesIn($tree);

                $this->assertSame([
                    'App\Http\Pages\ShelfPage' => 'Domain\Shipping\Http\Pages\ShelfPage',
                    'App\Support\Resolver\Scopes\ShelfScope' => 'Domain\Shipping\Resolvers\Scopes\ShelfScope',
                    'App\Warehouse\Dtos\ShelfLabel' => 'Domain\Shipping\Dtos\ShelfLabel',
                ], $moves);
            }

            public function test_a_class_two_domains_use_and_a_class_nothing_uses_stay_in_core(): void
            {
                $tree = new CodebaseTree([], base_path(self::ROOT));

                $moves = new CoreClassesIntoTheirDomains()->movesIn($tree);

                $this->assertArrayNotHasKey('App\Warehouse\Dtos\SharedTag', $moves);
                $this->assertArrayNotHasKey('App\Warehouse\Dtos\UnusedCrate', $moves);
            }
        };
    }
}
