<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Skills\Resolvers;

use App\Deprecated\Http\Pages\PageDataResolver;
use App\Deprecated\Http\Requests\Skills\SkillsRequest;
use App\Deprecated\Http\View\Skills\SkillItemBuilder;
use App\Deprecated\Http\View\Skills\SkillPageTargetData;
use App\Deprecated\Http\View\Skills\SkillProfileAccess;
use App\Deprecated\Resolvers\Skills\DisabledSkillKeysResolver;
use App\Deprecated\Sessions\Contracts\ProfileSettingsReader;
use App\Deprecated\Skills\Contracts\SkillCatalogue;
use App\Deprecated\Skills\Dtos\SkillKey;
use App\Deprecated\Skills\Enums\SkillAccess;
use App\Deprecated\Skills\FrontMatter;
use App\Deprecated\Skills\Support\SkillAccessesOfProfile;
use App\Deprecated\Support\MarkdownText;
use Illuminate\Container\Attributes\Scoped;

/**
 * The skill a skill's page is about, read with what each profile gets of it.
 *
 * @extends PageDataResolver<SkillPageTargetData>
 */
#[Scoped]
final class SkillPageTargetDataResolver extends PageDataResolver
{
    public function __construct(
        private readonly SkillsRequest $request,
        private readonly SkillCatalogue $catalogue,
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

    /**
     * @return list<SkillProfileAccess>
     */
    private function profileAccessesFor(SkillKey $key): array
    {
        $choices = $this->profiles->skillChoices();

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
