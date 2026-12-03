<?php

declare(strict_types=1);

namespace App\Http\Pages\Skills\Resolvers;

use App\Http\Pages\Resolver;
use App\Http\Requests\Skills\SkillsRequest;
use App\Http\View\Skills\SkillProfileAccess;
use App\Http\View\Skills\SkillReader;
use App\Http\View\Skills\SkillRows;
use App\Profiles\Models\Profile;
use App\Skills\Contracts\SkillRepository;
use App\Skills\Enums\SkillAccess;
use App\Skills\FrontMatter;
use App\Skills\Models\DisabledSkill;
use App\Skills\Models\ProfileSkill;
use App\Support\MarkdownText;
use Spatie\LaravelData\Optional;

/**
 * The skill the Skills page's address names, read with what each profile gets of it; none while the page names none.
 *
 * @extends Resolver<SkillReader|Optional>
 */
final class SkillReaderResolver extends Resolver
{
    public function __construct(
        private readonly SkillsRequest $request,
        private readonly SkillRepository $catalogue,
        private readonly SkillRows $rows,
    ) {}

    public function resolve(): SkillReader|Optional
    {
        if (! $this->request->isShowingOne()) {
            return Optional::create();
        }

        $key = $this->request->shownKey();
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

        return new SkillReader($row, FrontMatter::of($text), $bodyHtml, $profiles);
    }
}
