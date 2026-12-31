<?php

declare(strict_types=1);

namespace Domain\Skills\Http\Resolvers;

use App\Engine\Triggers\Data\MessageWordConditionData;
use App\Engine\Triggers\SpokenWords;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Skills\Http\Data\TriggerPluralData;
use Domain\Skills\Http\Requests\SkillDetailsRequest;
use Override;

/**
 * The forms of the words the address names, while a user types them.
 *
 * @implements PageResolver<list<TriggerPluralData>>
 */
final readonly class SkillTriggerPluralsResolver implements PageResolver
{
    public function __construct(private SkillDetailsRequest $request) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function resolve(): array
    {
        $words = array_slice($this->request->typedWords(), 0, MessageWordConditionData::MOST_WORDS);

        return array_map(
            static fn (string $word): TriggerPluralData => new TriggerPluralData($word, SpokenWords::formsOf($word)),
            $words,
        );
    }
}
