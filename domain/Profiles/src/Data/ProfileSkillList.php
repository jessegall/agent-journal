<?php

declare(strict_types=1);

namespace Domain\Profiles\Data;

use App\Deprecated\Http\View\Skills\SkillItem;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The shown profile's skills: those its agents get, and those Add a skill offers, which it cannot load yet.
 *
 * @deprecated
 */
#[TypeScript]
final class ProfileSkillList extends Data
{
    /**
     * @param  list<GivenSkill>  $given
     * @param  list<SkillItem>  $addable
     */
    public function __construct(
        #[DataCollectionOf(GivenSkill::class)]
        public readonly array $given,
        #[DataCollectionOf(SkillItem::class)]
        public readonly array $addable,
    ) {}
}
