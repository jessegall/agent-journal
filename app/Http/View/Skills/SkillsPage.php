<?php

declare(strict_types=1);

namespace App\Http\View\Skills;

use App\Http\Pages\Attributes\Resolver;
use App\Skills\Resolvers\ShownSkillResolver;
use App\Skills\Resolvers\SkillRowsResolver;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Skills page: every skill of the catalogue, and the one its address names read beside them with what each profile
 * gets of it.
 */
#[TypeScript]
final class SkillsPage extends Data
{
    /**
     * @param  list<SkillRow>  $skills
     */
    public function __construct(
        #[DataCollectionOf(SkillRow::class), Resolver(SkillRowsResolver::class)]
        public readonly array $skills,
        #[Resolver(ShownSkillResolver::class)]
        public readonly SkillReader|Optional $shown,
    ) {}
}
