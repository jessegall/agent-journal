<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Skills;

use App\Deprecated\Skills\CanonicalRenderer;
use App\Deprecated\Skills\ConditionTree;
use App\Deprecated\Skills\Contracts\SkillCatalogue as SkillCatalogueContract;
use App\Deprecated\Skills\Dtos\SkillOwner;
use App\Deprecated\Skills\Exceptions\SkillDeclarationInvalid;
use App\Deprecated\Skills\FileMarkdownExcerptReader;
use App\Deprecated\Skills\SkillRegistry;
use App\Deprecated\Skills\Support\SkillCatalogue;
use Tests\Fixtures\Skills\Guide\GuideSkill;
use Tests\Deprecated\TestCase;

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
                [new SkillOwner('Guide', base_path('tests/Deprecated/Fixtures/Skills/Guide'), [GuideSkill::class], false)],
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
        $renderer = new CanonicalRenderer($this->app->make(FileMarkdownExcerptReader::class));
        $conditions = $this->app->make(ConditionTree::class);

        return SkillCatalogue::build(
            $registry,
            $this->app,
            $renderer,
            $conditions,
            [],
        );
    }
}
