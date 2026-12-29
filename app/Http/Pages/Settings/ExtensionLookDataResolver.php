<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Engine\Actors\CurrentActor;
use App\Engine\Extensions\Commands\InstallExtension\InstallExtensionCommand;
use App\Engine\Extensions\Dto\ExtensionRefusal;
use App\Engine\Extensions\Dto\InstalledExtension;
use App\Engine\Extensions\ExtensionFiles;
use App\Engine\Extensions\ExtensionInstallSupport;
use App\Engine\Extensions\ExtensionList;
use App\Engine\Extensions\Models\Extension;
use App\Engine\Extensions\Models\ExtensionVersion;
use App\Engine\Git\RemoteSettingsReader;
use App\Engine\Git\RepositoryAddress;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Http\Data\CreationFieldData;
use App\Http\Data\CreationFormData;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\ExtensionFactData;
use App\Http\Data\ExtensionLookData;
use App\Http\Data\ExtensionTextData;
use App\Http\Data\PageActionData;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Pages\Contracts\PlacedResolver;
use App\Http\Requests\SettingExtensionVersionRequest;
use App\Http\Support\ExtensionAddsReader;
use App\Http\Support\ExtensionMenuReader;
use App\Http\Support\ExtensionRunReader;
use App\Http\Support\ExtensionSetupReader;
use Illuminate\Support\Str;
use Override;

/**
 * What the version of the address is: where it comes from, whether it fits and what it brings, with the way to install
 * it.
 *
 * @implements PageResolver<ExtensionLookData>
 */
final readonly class ExtensionLookDataResolver implements PageResolver, PlacedResolver
{
    public function __construct(
        private SettingExtensionVersionRequest $request,
        private CurrentActor $current,
        private RemoteSettingsReader $remotes,
        private ExtensionMenuReader $menu,
        private ExtensionList $list,
        private ExtensionRunReader $runs,
        private ExtensionInstallSupport $support,
        private ExtensionAddsReader $adds,
        private ExtensionSetupReader $setups,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function place(): RecordReference
    {
        return new RecordReference('extension', $this->request->version()->extension_id);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function resolve(): ExtensionLookData
    {
        $version = $this->request->version();
        $facts = $version->facts;
        $address = $version->extension->address;
        $refusals = array_map(static fn (ExtensionRefusal $refusal): string => $refusal->words(), $version->refusalList());
        $accounts = $this->remotes->accountNamesFor($address, $this->current->actor()->actorId());

        $readAs = Option::fromValue($accounts[0] ?? null)->map(
            static fn (string $account): string => __('core.pages.settings.extensions.read_as', [
                'account' => $account,
            ]),
        );

        $fitsText = Option::when($refusals === [], static fn () => __('core.pages.settings.extensions.fits_yes'));

        $menuNote = Option::when($facts->changesMenu, static fn () => __('core.pages.settings.extensions.changes_menu'));

        $install = $this->installOf($version);

        $retry = $install->map(static fn (CreationFormData $form): PageActionData => PageActionData::dialog(
            __('core.pages.settings.extensions.run.retry'),
            $form->dialog,
        ));

        $isInstalled = $this->isInstalled($version);
        $setupStart = $isInstalled ? $this->setupStartOf($version->extension) : new None();

        $installedHref = Option::when($isInstalled, static fn () => $setupStart->getOrElse(
            route('settings.extensions.show', ['extension' => $version->extension_id], false),
        ));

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
            'menu' => $facts->navigation === [] ? [] : $this->menu->previewWith($facts->navigation),
            'newLabel' => __('core.pages.settings.extensions.new'),
            'menuNote' => $menuNote,
            'noteTitle' => __('core.pages.settings.extensions.note_title'),
            'noteText' => __('core.pages.settings.extensions.note_text', [
                'owner' => RepositoryAddress::ownerNameOf($address),
            ]),
            'install' => $install->map(static fn (CreationFormData $form): PageActionData => PageActionData::dialog(
                __('core.pages.settings.extensions.install'),
                $form->dialog,
            )),
            'cancelLabel' => __('core.frontend.words.cancel'),
            'forms' => $install->map(static fn (CreationFormData $form): array => [$form])->getOrElse([]),
            'run' => $this->runs->runOf($version, $retry),
            'installedHref' => $installedHref,
            'opensSetup' => $setupStart->isDefined(),
            'installedLabel' => __('core.pages.settings.extensions.installed_already'),
            'copyLabel' => __('core.pages.settings.extensions.run.copy'),
            'notYet' => $this->support->unsupportedReason(),
            'stoppedNotice' => $this->runs->stoppedNoticeOf($version),
        ]);
    }

    /**
     * Where the install goes on at once: the first stage of a setup the viewer never began; none otherwise.
     *
     * @param  Extension  $extension
     * @return Option<string>
     */
    private function setupStartOf(Extension $extension): Option
    {
        return $this->setups->pendingStartOf($extension, $this->current->actor());
    }

    /**
     * The version, who it says made it and where it comes from.
     *
     * @param  ExtensionVersion  $version
     * @return list<ExtensionFactData>
     */
    private function factsOf(ExtensionVersion $version): array
    {
        $rows = [new ExtensionFactData(__('core.pages.settings.extensions.version'), $version->version)];

        if ($version->facts->authors !== []) {
            $label = __('core.pages.settings.extensions.made_by');

            $rows[] = new ExtensionFactData($label, implode(', ', $version->facts->authors));
        }

        $from = Str::after($version->extension->address, '://');

        $rows[] = new ExtensionFactData(__('core.pages.settings.extensions.from'), $from);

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
                $name = basename($path) === 'SKILL.md' ? basename(dirname($path)) : basename($path, '.md');

                return new ExtensionTextData(Str::headline($name), $files[$path] ?? '');
            },
            $version->facts->agentTexts,
        );
    }

    /**
     * Whether the journal runs this very version.
     */
    private function isInstalled(ExtensionVersion $version): bool
    {
        return array_any(
            $this->list->installed(),
            static fn (InstalledExtension $entry): bool => $entry->version === $version->id,
        );
    }

    /**
     * The dialog that installs the version with the password; none for one that does not fit or is installed.
     *
     * @param  ExtensionVersion  $version
     * @return Option<CreationFormData>
     */
    private function installOf(ExtensionVersion $version): Option
    {
        $isSupported = $this->support->unsupportedReason()->isEmpty();

        if (! $isSupported || $version->refusals !== [] || $this->isInstalled($version)) {
            return new None();
        }

        $dialog = DialogReferenceData::to(InstallExtensionCommand::class);
        $password = CreationFieldData::password('password', __('core.pages.settings.danger.password_label'));
        $title = $version->extension->title->getOrElse($version->extension->package);

        return new Some(CreationFormData::of(
            $dialog,
            __('core.pages.settings.extensions.install_title', ['name' => $title]),
            [$password],
            __('core.pages.settings.extensions.install'),
            route('settings.extensions.install', ['version' => $version->id]),
        ));
    }
}
