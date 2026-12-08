<?php

declare(strict_types=1);

namespace Tests\Unit\Skills;

use App\Resolvers\Skills\StoredSkillsResolver;
use App\Skills\CanonicalRenderer;
use App\Skills\ConditionTree;
use App\Skills\Contracts\SkillCatalogue as SkillCatalogueContract;
use App\Skills\Dtos\SkillOwner;
use App\Skills\Exceptions\SkillDeclarationInvalid;
use App\Skills\FileMarkdownExcerptReader;
use App\Skills\SkillRegistry;
use App\Skills\Support\SkillCatalogue;
use App\Support\Resolver\ResolverFactory;
use Tests\Fixtures\Skills\Guide\GuideSkill;
use Tests\TestCase;

/**
 * The catalogue builds every declared skill per request, checks its key against its owner and every other key, and
 * renders it; the registry it reads holds class names only.
 */
final class SkillCatalogueTest extends TestCase
{
    public function test_a_module_can_not_declare_a_journal_key(): void
    {
        $this->expectException(SkillDeclarationInvalid::class);
        $this->expectExceptionMessage(SkillDeclarationInvalid::reservedKey('Guide', 'journal-guide')->getMessage());

        $this->catalogue(
            SkillRegistry::of(
                [new SkillOwner('Guide', base_path('tests/Fixtures/Skills/Guide'), [GuideSkill::class], false)],
            ),
        );
    }

    public function test_each_request_scope_builds_its_catalogue(): void
    {
        $first = $this->app->make(SkillCatalogueContract::class);
        $this->assertSame($first, $this->app->make(SkillCatalogueContract::class));

        $this->app->forgetScopedInstances();

        $this->assertNotSame($first, $this->app->make(SkillCatalogueContract::class));
    }

    private function catalogue(SkillRegistry $registry): SkillCatalogue
    {
        return SkillCatalogue::build(
            $registry,
            $this->app,
            new CanonicalRenderer($this->app->make(FileMarkdownExcerptReader::class)),
            $this->app->make(ConditionTree::class),
            ResolverFactory::make(StoredSkillsResolver::class),
        );
    }
}
