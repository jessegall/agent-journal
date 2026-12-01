<?php

declare(strict_types=1);

namespace App\Http\View\Profiles;

use App\Http\View\Skills\SkillRow;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The shown profile's skills: those its agents get, and those Add a skill offers, which it cannot load yet.
 */
#[TypeScript]
final class ProfileSkills extends Data
{
    /**
     * @param  list<GivenSkill>  $given
     * @param  list<SkillRow>  $addable
     */
    public function __construct(
        #[DataCollectionOf(GivenSkill::class)]
        public readonly array $given,
        #[DataCollectionOf(SkillRow::class)]
        public readonly array $addable,
    ) {}
}
