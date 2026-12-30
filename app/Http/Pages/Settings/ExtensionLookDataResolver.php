<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Engine\Actors\CurrentActor;
use App\Engine\Extensions\Data\ExtensionFacts;
use App\Engine\Extensions\Dto\ExtensionRefusal;
use App\Engine\Extensions\ExtensionFiles;
use App\Engine\Extensions\Models\ExtensionVersion;
use App\Engine\Git\Dto\RemoteAccount;
use App\Engine\Git\RemoteSettingsReader;
use App\Engine\Git\RepositoryAddress;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Data\ExtensionFactData;
use App\Http\Data\ExtensionLookData;
use App\Http\Data\ExtensionMenuPreviewData;
use App\Http\Data\ExtensionTextData;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Requests\SettingExtensionVersionRequest;
use App\Http\Support\ExtensionAddsReader;
use App\Http\Support\ExtensionMenuReader;
use Illuminate\Support\Str;
use Override;

/**
 * What the version of the address is: where it comes from, whether it fits and what it brings.
 *
 * @implements PageResolver<ExtensionLookData>
 */
final readonly class ExtensionLookDataResolver implements PageResolver
{
    public function __construct(
        private SettingExtensionVersionRequest $request,
        private CurrentActor $current,
        private RemoteSettingsReader $remotes,
        private ExtensionMenuReader $menu,
        private ExtensionAddsReader $adds,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function resolve(): ExtensionLookData
    {
        $version = $this->request->version();
        $facts = $version->facts;
        $address = $version->extension->address;

        $refusals = array_map(
            static fn (ExtensionRefusal $refusal): string => $refusal->words(),
            $version->refusalList(),
        );

        $readAs = $this->readerNameOf($version)->map(
            static fn (string $account): string => __('core.pages.settings.extensions.read_as', [
                'account' => $account,
            ]),
        );

        $fitsText = Option::when($refusals === [], static fn () => __('core.pages.settings.extensions.fits_yes'));

        $menuNote = Option::when(
            $facts->changesMenu,
            static fn () => __('core.pages.settings.extensions.changes_menu'),
        );

        return ExtensionLookData::from([
            'backLabel' => __('core.engine.settings.group.extensions.label'),
            'backHref' => route('settings.extensions', absolute: false),
            'facts' => $this->factsOf($version),
            'readAs' => $readAs,
            'connectHref' => $readAs->isDefined() ? $this->remotes->accountsAddress() : new None(),
            'connectLabel' => __('core.pages.settings.extensions.connect_another'),
            'fitsLabel' => __('core.pages.settings.extensions.fits'),
            'fitsText' => $fitsText,
            'refusals' => $refusals,
            'addsTitle' => __('core.pages.settings.extensions.adds'),
            'adds' => $this->adds->addsOf($facts),
            'textsTitle' => trans_choice('core.pages.settings.extensions.tells_agents', count($facts->agentTexts)),
            'texts' => $this->textsOf($version),
            'menuTitle' => __('core.pages.settings.extensions.menu'),
            'menu' => $this->menuPreview($facts),
            'newLabel' => __('core.pages.settings.extensions.new'),
            'menuNote' => $menuNote,
            'noteTitle' => __('core.pages.settings.extensions.note_title'),
            'noteText' => __('core.pages.settings.extensions.note_text', [
                'owner' => RepositoryAddress::ownerNameOf($address),
            ]),
            'cancelLabel' => __('core.frontend.words.cancel'),
            'installedLabel' => __('core.pages.settings.extensions.installed_already'),
            'copyLabel' => __('core.pages.settings.extensions.run.copy'),
        ]);
    }

    /**
     * The name of the account that read the version; none for one anybody reads, and for another user's account.
     *
     * @return Option<string>
     */
    private function readerNameOf(ExtensionVersion $version): Option
    {
        $address = $version->extension->address;
        $accounts = $this->remotes->accountsFor($address, $this->current->actor()->actorId());

        return $version->read_account_id->flatMap(static fn (string $id): Option => Option::fromValue(
            array_find($accounts, static fn (RemoteAccount $account): bool => $account->id === $id),
        ))->map(static fn (RemoteAccount $account): string => $account->name);
    }

    /**
     * The version, who it says made it and where it comes from.
     *
     * @param  ExtensionVersion  $version
     * @return list<ExtensionFactData>
     */
    private function factsOf(ExtensionVersion $version): array
    {
        $rows = [ExtensionFactData::from([
            'label' => __('core.pages.settings.extensions.version'),
            'value' => $version->version,
        ])];

        if ($version->facts->authors !== []) {
            $label = __('core.pages.settings.extensions.made_by');

            $rows[] = ExtensionFactData::from([
                'label' => $label,
                'value' => implode(', ', $version->facts->authors),
            ]);
        }

        $from = Str::after($version->extension->address, '://');

        $rows[] = ExtensionFactData::from([
            'label' => __('core.pages.settings.extensions.from'),
            'value' => $from,
        ]);

        return $rows;
    }

    /**
     * Each text the version sends every agent, as it stands in its files.
     *
     * @param  ExtensionVersion  $version
     * @return list<ExtensionTextData>
     */
    private function textsOf(ExtensionVersion $version): array
    {
        if ($version->facts->agentTexts === []) {
            return [];
        }

        $files = ExtensionFiles::unpack($version->files);

        return array_map(
            static function (string $path) use ($files): ExtensionTextData {
                $name = self::nameOfText($path);

                return ExtensionTextData::from([
                    'name' => Str::headline($name),
                    'text' => $files[$path] ?? '',
                ]);
            },
            $version->facts->agentTexts,
        );
    }

    /**
     * The menu as it will look, empty without navigation.
     *
     * @param  ExtensionFacts  $facts
     * @return list<ExtensionMenuPreviewData>
     */
    private function menuPreview(ExtensionFacts $facts): array
    {
        if ($facts->navigation === []) {
            return [];
        }

        return $this->menu->previewWith($facts->navigation);
    }

    /**
     * The name a text goes by, from its path.
     */
    private static function nameOfText(string $path): string
    {
        if (basename($path) === 'SKILL.md') {
            return basename(dirname($path));
        }

        return basename($path, '.md');
    }
}
