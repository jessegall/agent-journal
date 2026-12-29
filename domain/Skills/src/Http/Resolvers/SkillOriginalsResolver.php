<?php

declare(strict_types=1);

namespace Domain\Skills\Http\Resolvers;

use App\Http\Data\ShippedPartData;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Skills\Data\SkillActionsData;
use Domain\Skills\Http\Requests\SkillRequest;
use Domain\Skills\Models\Skill;
use Domain\Skills\Shipping\ShippedSkillReader;
use Domain\Skills\Support\SkillPartTexts;
use Override;

/**
 * The changed parts of the skill the address names beside what the journal ships.
 *
 * @implements PageResolver<list<ShippedPartData>>
 */
final readonly class SkillOriginalsResolver implements PageResolver
{
    public function __construct(
        private SkillRequest $request,
        private ShippedSkillReader $reader,
        private SkillPartTexts $texts,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function resolve(): array
    {
        $skill = $this->request->record();
        $parts = [];

        foreach ($this->reader->of($skill) as $shipped) {
            $parts = ShippedPartData::changedIn(
                $skill,
                Skill::versionOf($shipped),
                SkillActionsData::partLabels(),
                $this->texts,
                SkillActionsData::shippedCommands(),
                $skill->id,
            );
        }

        return $parts;
    }
}
