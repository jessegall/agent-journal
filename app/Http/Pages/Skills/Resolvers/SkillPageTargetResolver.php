<?php

declare(strict_types=1);

namespace App\Http\Pages\Skills\Resolvers;

use App\Http\Pages\PageDataResolver;
use App\Http\Requests\Skills\SkillsRequest;
use App\Http\View\Skills\SkillItemBuilder;
use App\Http\View\Skills\SkillPageTargetData;
use App\Http\View\Skills\SkillProfileAccess;
use App\Resolvers\Skills\DisabledSkillKeysResolver;
use App\Sessions\Contracts\ProfileSettingsReader;
use App\Skills\Contracts\SkillRepository;
use App\Skills\Dtos\SkillKey;
use App\Skills\Enums\SkillAccess;
use App\Skills\FrontMatter;
use App\Skills\Support\SkillAccessesOfProfile;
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
        private readonly ProfileSettingsReader $profiles,
    ) {}

    protected function resolveValue(): SkillPageTargetData
    {
        $key = $this->request->targetSkillKey();
        $entry = $this->catalogue->find($key);
        $profiles = $this->profileAccessesFor($key);

        $granted = array_filter($profiles, fn (SkillProfileAccess $profile) => $profile->access !== SkillAccess::None);
        $disabled = DisabledSkillKeysResolver::all()->resolve();
        $accessCount = count($granted);
        $record = $this->records->itemOf($entry, $disabled, $accessCount);
        $text = $entry->rendered->markdown;
        $markdown = FrontMatter::without($text);
        $bodyHtml = MarkdownText::body($markdown)->toSafeHtml();
        $frontMatter = FrontMatter::of($text);

        return new SkillPageTargetData($record, $frontMatter, $bodyHtml, $profiles);
    }

    /** @return list<SkillProfileAccess> */
    private function profileAccessesFor(SkillKey $key): array
    {
        $choices = $this->profiles->skillChoices(SkillItemBuilder::PROFILES);

        return array_map(
            fn (SkillAccessesOfProfile $choice) => $this->profileAccessOf($choice, $key),
            $choices,
        );
    }

    private function profileAccessOf(SkillAccessesOfProfile $choice, SkillKey $key): SkillProfileAccess
    {
        $access = $choice->accesses[$key->key] ?? SkillAccess::Access;

        return new SkillProfileAccess($choice->profile->key, $choice->profile->label, $access);
    }
}
