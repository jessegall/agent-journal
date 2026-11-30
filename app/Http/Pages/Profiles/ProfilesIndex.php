<?php

declare(strict_types=1);

namespace App\Http\Pages\Profiles;

use App\Http\Pages\Page;

use App\Models\Profiles\Profile;
use App\Support\Layout\DeclaredLayoutData;
use App\Http\Components\List\EmptyListState;
use App\Http\Components\Detail\LayoutBackData;
use App\Http\Components\Layout\LayoutPartData;
use App\Http\Components\Collection\LayoutRowData;
use App\Http\Components\List\ListPage;
use Spatie\LaravelData\Optional;

/**
 * The profiles as the shared list recipe, as the design draws it: each profile by its label with its one-line description
 * beneath, its reader beside it, and an informational empty state when there are none. Only the key, label and
 * description are read for the list.
 */
final readonly class ProfilesIndex extends Page
{
    private const int ROWS = 100;

    /**
     * @param  list<LayoutPartData>  $reader  the opened profile's reader, none for the index address
     */
    public function of(string $selectedKey, array $reader): DeclaredLayoutData
    {
        $profiles = Profile::findListed(self::ROWS);

        return ListPage::build()
            ->title('Profiles')
            ->rows(
                $profiles,
                fn (Profile $profile) => LayoutRowData::build()
                    ->key($profile->id)
                    ->label($profile->label)
                    ->detail($profile->description === '' ? Optional::create() : $profile->description)
                    ->href(route('accounts.profile', ['profile' => $profile->key], false))
                    ->isCurrent($profile->key === $selectedKey)
                    ->finish(),
            )
            ->empty(
                EmptyListState::build()
                    ->title('No profiles yet')
                    ->detail(
                        'A profile is a kind of subagent: the driver it runs, its models, its rules and whom it answers to.',
                    )
                    ->icon('users')
                    ->fillsPage(true)
                    ->finish(),
            )
            ->countingRows()
            ->withReader(
                LayoutBackData::build()
                    ->href(route('accounts.profiles', [], false))
                    ->label('Profiles')
                    ->finish(),
                ...$reader,
            )
            ->finish();
    }
}
