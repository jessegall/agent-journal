<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Engine\Actors\CurrentActor;
use App\Engine\Extensions\Commands\InstallExtension\InstallExtensionCommand;
use App\Engine\Extensions\Dto\InstalledExtension;
use App\Engine\Extensions\ExtensionInstallSupport;
use App\Engine\Extensions\ExtensionList;
use App\Engine\Extensions\Models\Extension;
use App\Engine\Extensions\Models\ExtensionVersion;
use App\Engine\Git\RepositoryAddress;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Http\Data\CreationFormData;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\ExtensionInstallData;
use App\Http\Data\PageActionData;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Pages\Contracts\PlacedResolver;
use App\Http\Requests\SettingExtensionVersionRequest;
use App\Http\Support\ExtensionFrames;
use App\Http\Support\ExtensionRunReader;
use App\Http\Support\ExtensionSetupReader;
use Override;

/**
 * The way to install the version of the address, and how its install goes.
 *
 * @implements PageResolver<ExtensionInstallData>
 */
final readonly class ExtensionInstallDataResolver implements PageResolver, PlacedResolver
{
    public function __construct(
        private SettingExtensionVersionRequest $request,
        private CurrentActor $current,
        private ExtensionList $list,
        private ExtensionRunReader $runs,
        private ExtensionInstallSupport $support,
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
    public function resolve(): ExtensionInstallData
    {
        $version = $this->request->version();
        $install = $this->installOf($version);

        $retry = $install->map(static fn (CreationFormData $form): PageActionData => PageActionData::dialog(
            __('core.pages.settings.extensions.run.retry'),
            $form->dialog,
        ));

        $isInstalled = $this->isInstalled($version);
        $setupStart = $this->setupStartWhen($isInstalled, $version);

        $installedHref = Option::when($isInstalled, static fn () => $setupStart->getOrElse(
            route('settings.extensions.show', ['extension' => $version->extension_id], false),
        ));

        return ExtensionInstallData::from([
            'install' => $install->map(static fn (CreationFormData $form): PageActionData => PageActionData::dialog(
                $form->submit,
                $form->dialog,
            )),
            'forms' => $install->map(static fn (CreationFormData $form): array => [$form])->getOrElse([]),
            'run' => $this->runs->runOf($version, $retry),
            'installedHref' => $installedHref,
            'opensSetup' => $setupStart->isDefined(),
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
     * The dialog that installs the version; none for one that does not fit or is installed.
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
        $title = ExtensionFrames::nameOf($version->extension);
        $owner = RepositoryAddress::ownerNameOf($version->extension->address);
        $trust = Option::fromValue(__('core.pages.settings.extensions.trust', ['owner' => $owner]));
        $isUpdate = $this->list->installedAs($version->extension->package)->isDefined();
        $word = $isUpdate ? 'update' : 'install';

        return new Some(CreationFormData::of(
            $dialog,
            __("core.pages.settings.extensions.{$word}_title", ['name' => $title]),
            [],
            __("core.pages.settings.extensions.{$word}"),
            route('settings.extensions.install', ['version' => $version->id]),
            $trust,
        ));
    }

    /**
     * Where the setup starts, when the extension is installed.
     *
     * @param  bool  $isInstalled
     * @param  ExtensionVersion  $version
     * @return Option<string>
     */
    private function setupStartWhen(bool $isInstalled, ExtensionVersion $version): Option
    {
        if (! $isInstalled) {
            return new None();
        }

        return $this->setupStartOf($version->extension);
    }
}
