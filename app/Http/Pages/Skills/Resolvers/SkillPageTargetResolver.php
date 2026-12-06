<?php

declare(strict_types=1);

namespace App\Http\Pages\Skills\Resolvers;

use App\Http\Pages\PageDataResolver;
use App\Http\Requests\Skills\SkillsRequest;
use App\Http\View\Skills\SkillItemBuilder;
use App\Http\View\Skills\SkillPageTargetData;
use App\Http\View\Skills\SkillProfileAccess;
use App\Profiles\Models\Profile;
use App\Resolvers\Profiles\ProfileResolver;
use App\Resolvers\Skills\DisabledSkillResolver;
use App\Resolvers\Skills\ProfileSkillResolver;
use App\Skills\Contracts\SkillRepository;
use App\Skills\Dtos\SkillKey;
use App\Skills\Enums\SkillAccess;
use App\Skills\FrontMatter;
use App\Support\MarkdownText;
use Illuminate\Container\Attributes\Scoped;

/**
 * The skill a skill's page is about, read with what each profile gets of it.
 *
 * @extends PageDataResolver<SkillPageTargetData>
 */
#[Scoped]
final class SkillPageTargetResolver extends PageDataResolver
{
    public function __construct(
        private readonly SkillsRequest $request,
        private readonly SkillRepository $catalogue,
        private readonly SkillItemBuilder $records,
    ) {}

    protected function resolveValue(): SkillPageTargetData
    {
        $key = $this->request->targetSkillKey();
        $entry = $this->catalogue->find($key);
        $profiles = $this->profileAccessesFor($key);

        $granted = array_filter($profiles, fn (SkillProfileAccess $profile) => $profile->access !== SkillAccess::None);
        $record = $this->records->itemOf($entry, DisabledSkillResolver::keys()->resolve(), count($granted));
        $text = $entry->rendered->markdown;
        $bodyHtml = MarkdownText::body(FrontMatter::without($text))->toSafeHtml();

        return new SkillPageTargetData($record, FrontMatter::of($text), $bodyHtml, $profiles);
    }

    /** @return list<SkillProfileAccess> */
    private function profileAccessesFor(SkillKey $key): array
    {
        $accesses = ProfileSkillResolver::accessesTo($key)->resolve();

        return array_map(
            function (Profile $profile) use ($accesses) {
                $resource = $profile->asResource();

                $access = $accesses[$profile->id] ?? SkillAccess::Access;

                return new SkillProfileAccess($resource->key, $resource->label, $access);
            },
            array_values(ProfileResolver::listed(SkillItemBuilder::PROFILES)->many()->resolve()->all()),
        );
    }
}
