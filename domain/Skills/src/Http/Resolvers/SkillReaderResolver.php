<?php

declare(strict_types=1);

namespace Domain\Skills\Http\Resolvers;

use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Skills\Http\Requests\SkillRequest;

/**
 * The skill the address names, as the reader beside the list shows it.
 *
 * @implements PageResolver<RecordReaderData>
 */
final readonly class SkillReaderResolver implements PageResolver
{
    private const string DESCRIPTION = 'Description';

    public function __construct(private SkillRequest $request) {}

    /**
     * The skill's reader.
     */
    public function resolve(): RecordReaderData
    {
        $skill = $this->request->skill();

        return RecordReaderData::titled("Skill {$skill->number}")
            ->withSubtitle($skill->name)
            ->withField(self::DESCRIPTION, $skill->description)
            ->withBody($skill->body);
    }
}
