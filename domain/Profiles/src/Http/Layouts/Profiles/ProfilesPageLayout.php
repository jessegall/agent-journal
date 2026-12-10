<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Layouts\Profiles;

use App\Deprecated\Http\Dtos\ListSubject;
use App\Deprecated\Http\Enums\PageData;
use App\Deprecated\Http\Layouts\ListPage\ListPageLayout;
use App\Engine\Pages\Enums\Icon;
use App\Deprecated\Http\Pages\ListPage\Data\ListPageItemData;
use App\Deprecated\Http\Pages\ListPage\Data\PageNoticeData;
use Domain\Profiles\Models\Profile;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Every Profiles page: every profile, each a kind of subagent, and beside the list what the page names for its slot.
 *
 * @extends ListPageLayout<Profile>
 *
 * @deprecated
 */
#[TypeScript]
abstract class ProfilesPageLayout extends ListPageLayout
{
    public const string COMPONENT = 'profiles/Index';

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

    protected function listSubjects(): array
    {
        return [ListSubject::of(PageData::Profiles)];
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

    protected function itemsOf(Collection $items): array
    {
        return array_values($items->map($this->itemOf(...))->all());
    }

    private function itemOf(Profile $profile): ListPageItemData
    {
        $resource = $profile->asResource();
        $href = route('accounts.profile', ['profile' => $resource->key], false);

        $itemKey = $resource->key->key;

        return ListPageItemData::link($itemKey, $resource->label, $resource->description, $href, Icon::Profiles);
    }
}
