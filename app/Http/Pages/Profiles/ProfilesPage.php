<?php

declare(strict_types=1);

namespace App\Http\Pages\Profiles;

use App\Http\Navigation\Enums\Icon;
use App\Http\Pages\Attributes\Resolver;
use App\Http\Pages\ListPage\Data\ListPageRowData;
use App\Http\Pages\ListPage\Data\PageNoticeData;
use App\Http\Pages\ListPage\ListPage;
use App\Http\Pages\Profiles\Resolvers\ProfileDetailResolver;
use App\Http\Pages\Profiles\Resolvers\ProfileSettingsEditorResolver;
use App\Http\Pages\Profiles\Resolvers\ProfileSkillsResolver;
use App\Http\View\Profiles\ProfileDetail;
use App\Http\View\Profiles\ProfileSkills;
use App\Profiles\Data\ProfileSettingsEditorData;
use App\Profiles\Models\Profile;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Profiles page: every profile, each a kind of subagent, and the one the address names read beside them.
 *
 * @extends ListPage<Profile>
 */
#[TypeScript]
final class ProfilesPage extends ListPage
{
    public const string COMPONENT = 'profiles/Index';

    public function __construct(
        #[Resolver(ProfileDetailResolver::class)]
        public readonly ProfileDetail|Optional $shown,
        #[Resolver(ProfileSkillsResolver::class)]
        public readonly ProfileSkills|Optional $skills,
        #[Resolver(ProfileSettingsEditorResolver::class)]
        public readonly ProfileSettingsEditorData|Optional $editor,
    ) {}

    public function component(): string
    {
        return self::COMPONENT;
    }

    protected function title(): string
    {
        return 'Profiles';
    }

    protected function query(): Builder
    {
        return Profile::query()->inKeyOrder();
    }

    protected function emptyNotice(): PageNoticeData
    {
        return new PageNoticeData(
            Icon::Profiles,
            'No profiles yet',
            'A profile is a kind of subagent: the driver it runs, its models, its rules and whom it answers to.',
        );
    }

    protected function startNotice(): PageNoticeData
    {
        return new PageNoticeData(
            Icon::Profiles,
            'Profiles',
            'A profile is a kind of agent: what it runs on, its skills and its rules. Choose one to read it.',
        );
    }

    protected function selectedKey(): string|null
    {
        return $this->shown instanceof ProfileDetail ? $this->shown->key : null;
    }

    protected function rowsOf(Collection $items): array
    {
        return array_values($items->map($this->rowOf(...))->all());
    }

    private function rowOf(Profile $profile): ListPageRowData
    {
        $resource = $profile->asResource();
        $href = route('accounts.profile', ['profile' => $resource->key], false);

        return new ListPageRowData($resource->key, $resource->label, $resource->description, $href);
    }
}
