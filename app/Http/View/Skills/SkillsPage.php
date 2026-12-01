<?php

declare(strict_types=1);

namespace App\Http\View\Skills;

use App\Http\Requests\Skills\SkillsRequest;
use App\Models\Profiles\Profile;
use App\Models\Skills\DisabledSkill;
use App\Models\Skills\ProfileSkill;
use App\Skills\Contracts\SkillResolver;
use App\Skills\Enums\SkillAccess;
use App\Skills\FrontMatter;
use App\Support\MarkdownText;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Lazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Skills page: every skill of the catalogue, and the one its address names read beside them with what each profile
 * gets of it.
 */
#[TypeScript]
final class SkillsPage extends Data
{
    /**
     * @var list<SkillRow>
     */
    #[DataCollectionOf(SkillRow::class)]
    public readonly Lazy|array $skills;

    public readonly Lazy|SkillReader $shown;

    public function __construct(
        // ----------[ Dependencies ]----------

        #[Hidden, FromContainer(SkillsRequest::class)]
        public readonly SkillsRequest $request,
        #[Hidden, FromContainer(SkillResolver::class)]
        public readonly SkillResolver $catalogue,
        #[Hidden, FromContainer(SkillRows::class)]
        public readonly SkillRows $rows,
    ) {
        $this->skills = Lazy::closure(fn () => $this->rows->all());
        $this->shown = Lazy::when($this->request->isShowingOne(...), $this->resolveShown(...));
    }

    // ----------[ Resolvers ]----------

    private function resolveShown(): SkillReader
    {
        $key = $this->request->shownKey();
        $entry = $this->catalogue->find($key);
        $accesses = ProfileSkill::resolveAccessesTo($key);

        $profiles = array_map(
            fn (Profile $profile) => new SkillProfileAccess(
                $profile->key,
                $profile->label,
                $accesses[$profile->id] ?? SkillAccess::Access,
            ),
            Profile::findListed(SkillRows::PROFILES),
        );

        $granted = array_filter($profiles, fn (SkillProfileAccess $profile) => $profile->access !== SkillAccess::None);
        $row = $this->rows->rowOf($entry, DisabledSkill::resolveKeys(), count($granted));
        $text = $entry->rendered->markdown;
        $bodyHtml = MarkdownText::body(FrontMatter::without($text))->toSafeHtml();

        return new SkillReader($row, FrontMatter::of($text), $bodyHtml, $profiles);
    }
}
