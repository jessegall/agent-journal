<?php

declare(strict_types=1);

namespace Domain\Skills\Http\Resolvers;

use App\Engine\Triggers\Data\TriggerFormData;
use App\Engine\Triggers\TriggerFormReader;
use App\Http\Pages\Contracts\PageResolver;
use Override;

/**
 * The triggers that can be chosen for a skill, with their fields.
 *
 * @implements PageResolver<list<TriggerFormData>>
 */
final readonly class SkillTriggerFormsResolver implements PageResolver
{
    public function __construct(private TriggerFormReader $forms) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function resolve(): array
    {
        return $this->forms->all();
    }
}
