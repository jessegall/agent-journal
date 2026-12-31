<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Engine\Actors\CurrentActor;
use App\Engine\Extensions\Dto\ExtensionFetchNote;
use App\Engine\Extensions\Enums\ExtensionFetchState;
use App\Engine\Extensions\ExtensionFetchNotes;
use App\Engine\Git\RemoteSettingsReader;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Http\Data\ExtensionAccountData;
use App\Http\Data\ExtensionFetchData;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Pages\Contracts\PlacedResolver;
use App\Enums\Icon;
use App\Engine\Git\Dto\RepositoryLink;
use App\Http\Pages\Setups\Data\SetupOptionData;
use Override;

/**
 * How the viewer's last look at a link stands.
 *
 * @implements PageResolver<Option<ExtensionFetchData>>
 */
final readonly class ExtensionFetchDataResolver implements PageResolver, PlacedResolver
{
    private const string GITHUB = 'github.com';

    public function __construct(
        private CurrentActor $current,
        private ExtensionFetchNotes $notes,
        private RemoteSettingsReader $remotes,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function place(): RecordReference
    {
        return new RecordReference('actor', $this->current->actor()->actorId());
    }

    /**
     * How the viewer's last look stands; none when they asked for none lately.
     *
     * @return Option<ExtensionFetchData>
     */
    #[Override]
    public function resolve(): Option
    {
        return $this->notes->of($this->current->actor()->actorId())->map($this->fetchDataOf(...));
    }

    /**
     * The look with its words, and who could not see the repository.
     *
     * @param  ExtensionFetchNote  $note
     * @return ExtensionFetchData
     */
    private function fetchDataOf(ExtensionFetchNote $note): ExtensionFetchData
    {
        $host = $note->host === self::GITHUB ? 'GitHub' : $note->host;

        $values = [
            'repository' => $note->repository,
            'host' => $host,
        ];

        $textKey = $note->accounts === [] && $note->choices === [] ? 'missing_text' : 'missing_text_accounts';

        [$title, $text] = match ($note->state) {
            ExtensionFetchState::Looking => [__('core.pages.settings.extensions.looking', $values), new None()],
            ExtensionFetchState::Missing => [
                __('core.pages.settings.extensions.missing', $values),
                new Some(__("core.pages.settings.extensions.{$textKey}")),
            ],
            ExtensionFetchState::Found => [$note->repository, new None()],
            ExtensionFetchState::Choose => [__('core.pages.settings.extensions.which_account', $values), new None()],
        };

        $accounts = array_map(
            static fn (string $name): ExtensionAccountData => ExtensionAccountData::from([
                'name' => $name,
                'line' => __('core.pages.settings.extensions.cannot_see'),
            ]),
            $note->accounts,
        );

        $href = $note->versionId->map(
            static fn (string $id): string => route('settings.extensions.versions', ['version' => $id], false),
        );

        $connectLabel = $note->accounts === []
            ? __('core.pages.settings.extensions.connect')
            : __('core.pages.settings.extensions.connect_another');

        $icon = $note->host === self::GITHUB ? Icon::Github : Icon::Link;

        return new ExtensionFetchData(
            $note->state,
            $title,
            $text,
            $accounts,
            $this->remotes->accountsAddress(),
            $connectLabel,
            __('core.pages.settings.extensions.connect_line', ['host' => $host]),
            $icon,
            $href,
            $note->asked,
            $note->link,
            array_map(self::choiceOf(...), $note->choices),
            $this->hasUntriedAccount($note),
        );
    }

    /**
     * Whether nothing was found and an account was connected since, which the look can be tried with.
     */
    private function hasUntriedAccount(ExtensionFetchNote $note): bool
    {
        if (! $note->state->is(ExtensionFetchState::Missing)) {
            return false;
        }

        $address = $note->link->flatMap(RepositoryLink::read(...))
            ->map(static fn (RepositoryLink $link): string => $link->address->webAddress());

        $actorId = $this->current->actor()->actorId();

        foreach ($address as $found) {
            return array_diff($this->remotes->accountNamesFor($found, $actorId), $note->accounts) !== [];
        }

        return false;
    }

    /**
     * The card of an account to read with.
     *
     * @param  array{id: string, name: string, login: string}  $account
     * @return SetupOptionData
     */
    private static function choiceOf(array $account): SetupOptionData
    {
        return SetupOptionData::forChoice($account['id'], Icon::Github, $account['name'], $account['login']);
    }
}
