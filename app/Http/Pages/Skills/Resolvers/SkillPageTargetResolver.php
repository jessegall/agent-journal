<?php

declare(strict_types=1);

namespace App\Http\Pages\Skills\Resolvers;

use App\Http\Pages\Resolver;
use App\Http\Requests\Skills\SkillsRequest;
use App\Http\View\Skills\SkillPageTargetData;
use App\Http\View\Skills\SkillProfileAccess;
use App\Http\View\Skills\SkillRows;
use App\Profiles\Models\Profile;
use App\Skills\Contracts\SkillRepository;
use App\Skills\Enums\SkillAccess;
use App\Skills\FrontMatter;
use App\Skills\Models\DisabledSkill;
use App\Skills\Models\ProfileSkill;
use App\Support\MarkdownText;

/**
 * The skill a skill's page is about, read with what each profile gets of it.
 *
 * @extends Resolver<SkillPageTargetData>
 */
final class SkillPageTargetResolver extends Resolver
{
    public function __construct(
        private readonly SkillsRequest $request,
        private readonly SkillRepository $catalogue,
        private readonly SkillRows $rows,
    ) {}

    public function resolve(): SkillPageTargetData
    {
        $key = $this->request->targetSkillKey();
        $entry = $this->catalogue->find($key);
        $accesses = ProfileSkill::resolveAccessesTo($key);

        $profiles = array_map(
            function (Profile $profile) use ($accesses) {
                $resource = $profile->asResource();

                $access = $accesses[$profile->id] ?? SkillAccess::Access;

                return new SkillProfileAccess($resource->key, $resource->label, $access);
            },
            Profile::findListed(SkillRows::PROFILES),
        );

        $granted = array_filter($profiles, fn (SkillProfileAccess $profile) => $profile->access !== SkillAccess::None);
        $row = $this->rows->rowOf($entry, DisabledSkill::resolveKeys(), count($granted));
        $text = $entry->rendered->markdown;
        $bodyHtml = MarkdownText::body(FrontMatter::without($text))->toSafeHtml();

        return new SkillPageTargetData($row, FrontMatter::of($text), $bodyHtml, $profiles);
    }
}
