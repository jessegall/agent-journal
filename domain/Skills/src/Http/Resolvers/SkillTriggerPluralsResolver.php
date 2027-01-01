<?php

declare(strict_types=1);

namespace Domain\Skills\Http\Resolvers;

use App\Engine\Triggers\Data\TriggerPluralData;
use App\Engine\Triggers\TriggerPluralReader;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Skills\Http\Requests\SkillDetailsRequest;
use Override;

/**
 * The forms of the words the address names, while a user types them.
 *
 * @implements PageResolver<list<TriggerPluralData>>
 */
final readonly class SkillTriggerPluralsResolver implements PageResolver
{
    public function __construct(private SkillDetailsRequest $request, private TriggerPluralReader $plurals) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function resolve(): array
    {
        return $this->plurals->read($this->request->typedWords());
    }
}
