<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Engine\Extensions\Data\ExtensionFacts;
use App\Engine\Extensions\Dto\InstalledExtension;
use App\Engine\Extensions\ExtensionDataReader;
use App\Engine\Extensions\ExtensionList;
use App\Engine\Extensions\Models\Extension;
use App\Engine\Extensions\Models\ExtensionVersion;
use App\Engine\Git\RepositoryAddress;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Http\Data\DomainSwitchData;
use App\Http\Data\ExtensionActionsData;
use App\Http\Data\ExtensionDetailData;
use App\Http\Data\ExtensionRunData;
use App\Http\Data\ExtensionSetupRowData;
use App\Http\Data\PageActionData;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Pages\Contracts\PlacedResolver;
use App\Http\Requests\SettingExtensionRequest;
use App\Http\Support\ExtensionActionsReader;
use App\Http\Support\ExtensionAddsReader;
use App\Http\Support\ExtensionRunReader;
use App\Http\Support\ExtensionSetupReader;
use App\Http\Support\ExtensionSwitchReader;
use Illuminate\Support\Number;
use Override;

/**
 * The version of the extension of the address that runs, and what it adds.
 *
 * @implements PageResolver<ExtensionDetailData>
 */
final readonly class ExtensionDetailDataResolver implements PageResolver, PlacedResolver
{
    public function __construct(
        private SettingExtensionRequest $request,
        private ExtensionList $list,
        private ExtensionAddsReader $adds,
        private ExtensionSwitchReader $switches,
        private ExtensionDataReader $data,
        private ExtensionActionsReader $actions,
        private ExtensionSetupReader $setups,
        private ExtensionRunReader $runs,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function place(): RecordReference
    {
        return new RecordReference('extension', $this->request->extension()->id);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function resolve(): ExtensionDetailData
    {
        $extension = $this->request->extension();
        $version = $this->runningVersionOf($extension);

        $facts = $version->map(static fn (ExtensionVersion $found): ExtensionFacts => $found->facts)
            ->getOrElse($extension->installedFacts()->getOrElse(new ExtensionFacts()));

        $owner = RepositoryAddress::read($extension->address)
            ->map(static fn (RepositoryAddress $found): string => $found->owner)
            ->getOrElse($extension->package);

        $counts = $this->data->countsOf([$extension])[$extension->id] ?? [];

        $actions = $this->actions->of(
            $extension,
            $counts,
            $this->list->installedAs($extension->package)->isDefined(),
            $this->actions->lastInstalledOf($extension),
        );

        $run = $this->runs->removalOf($extension, self::retryOf($actions));
        $isUnderWay = $run->filter(static fn (ExtensionRunData $found): bool => ! $found->isFailed)->isDefined();
        $entry = $this->list->installedAs($extension->package);
        $switch = $this->switchOf($extension, $run, $entry);
        $shownActions = $isUnderWay ? ExtensionActionsData::from() : $actions;

        return ExtensionDetailData::from([
            'versionTitle' => __('core.pages.settings.extensions.version'),
            'version' => $version->map(static fn (ExtensionVersion $found): string => $found->version),
            'from' => __('core.pages.settings.extensions.from_owner', ['owner' => $owner]),
            'addsLabel' => __('core.pages.settings.extensions.it_adds'),
            'addsSummary' => $this->adds->summaryOf($facts),
            'adds' => $this->adds->addsOf($facts),
            'showLabel' => __('core.pages.settings.extensions.show'),
            'hideLabel' => __('core.pages.settings.extensions.hide'),
            'switch' => $switch,
            'actions' => $shownActions,
            'notice' => $this->noticeOf($extension),
            'switchWord' => $switch->map(self::wordOf(...)),
            'dataTitle' => __('core.pages.settings.extensions.data_title'),
            'dataLine' => ExtensionActionsReader::countsLineOf($counts),
            'sizeLine' => $this->sizeLineOf($extension),
            'uninstallName' => __('core.pages.settings.extensions.uninstall.name'),
            'uninstallLine' => __('core.pages.settings.extensions.uninstall.line'),
            'isInstalled' => $this->list->installedAs($extension->package)->isDefined(),
            'setup' => $this->setupRowOf($extension, $switch),
            'run' => $run,
            'listHref' => route('settings.extensions', [], false),
            'goneNotice' => $this->goneNoticeOf($extension),
            'copyLabel' => __('core.pages.settings.extensions.run.copy'),
        ]);
    }

    /**
     * The way through its setup again; none for an extension that is off or has none.
     *
     * @param  Extension  $extension
     * @param  Option<DomainSwitchData>  $switch
     * @return Option<ExtensionSetupRowData>
     */
    private function setupRowOf(Extension $extension, Option $switch = new None()): Option
    {
        $isOff = $switch->filter(static fn (DomainSwitchData $found): bool => ! $found->isOn)->isDefined();

        if ($isOff) {
            return new None();
        }

        return $this->setups->startOf($extension)->map(static fn (string $start): ExtensionSetupRowData => (
            ExtensionSetupRowData::from([
                'heading' => __('core.pages.settings.extensions.setup.heading'),
                'name' => __('core.pages.settings.extensions.setup.name'),
                'line' => __('core.pages.settings.extensions.setup.line'),
                'buttonLabel' => __('core.pages.settings.extensions.setup.button'),
                'href' => $start,
            ])
        ));
    }

    /**
     * The button that asks for the removal again, as Try again; none where there is nothing to ask.
     *
     * @param  ExtensionActionsData  $actions
     * @return Option<PageActionData>
     */
    private static function retryOf(ExtensionActionsData $actions): Option
    {
        return Option::fromValue(array_find($actions->buttons, static fn (PageActionData $button): bool => $button
            ->isDangerous))->map(static fn (PageActionData $button): PageActionData => $button->named(
                __('core.pages.settings.extensions.run.retry'),
            ));
    }

    /**
     * That the extension and its data are deleted; none while it holds anything.
     *
     * @param  Extension  $extension
     * @return Option<string>
     */
    private function goneNoticeOf(Extension $extension): Option
    {
        $name = $extension->title->getOrElse($extension->package);

        return Option::when($this->isGone($extension), static fn (): string => __(
            'core.pages.settings.extensions.removal.deleted',
            ['name' => $name],
        ));
    }

    /**
     * Whether it is gone.
     */
    private function isGone(Extension $extension): bool
    {
        return $this->list->installedAs($extension->package)->isEmpty() && ! $extension->hasKeptData();
    }

    /**
     * The word for whether the switch is on.
     */
    private static function wordOf(DomainSwitchData $switch): string
    {
        if ($switch->isOn) {
            return __('core.pages.settings.extensions.is_on');
        }

        return __('core.pages.settings.extensions.is_off');
    }

    /**
     * The room its tables take; none for one without tables.
     *
     * @param  Extension  $extension
     * @return Option<string>
     */
    private function sizeLineOf(Extension $extension): Option
    {
        ['bytes' => $bytes, 'tables' => $tables] = $this->data->sizeOf($extension);

        if ($tables === 0) {
            return new None();
        }

        $values = [
            'size' => Number::fileSize($bytes),
            'count' => $tables,
        ];

        return new Some(trans_choice('core.pages.settings.extensions.data_size', $tables, $values));
    }

    /**
     * That it is switched off from outside; none otherwise.
     *
     * @param  Extension  $extension
     * @return Option<string>
     */
    private function noticeOf(Extension $extension): Option
    {
        $isOutside = $this->list->installedAs($extension->package)->filter(
            fn (InstalledExtension $entry): bool => $this->list->isSwitchedOff($entry->package),
        )->isDefined();

        if ($isOutside) {
            return new Some(__('core.pages.settings.extensions.status.outside'));
        }

        // What an installed version declares is noted once the updater reaches the journal with it.
        if ($this->list->installedAs($extension->package)->isDefined() && $extension->installedFacts()->isEmpty()) {
            return new Some(__('core.pages.settings.extensions.status.unsaved'));
        }

        return new None();
    }

    /**
     * The version the journal runs; none while it runs none of this extension.
     *
     * @param  Extension  $extension
     * @return Option<ExtensionVersion>
     */
    private function runningVersionOf(Extension $extension): Option
    {
        return $this->list->installedAs($extension->package)->flatMap(
            static fn (InstalledExtension $entry): Option => ExtensionVersion::findById($entry->version),
        );
    }

    /**
     * The switch of the extension, unless it is being run.
     *
     * @param  Extension  $extension
     * @param  Option<mixed>  $run
     * @param  Option<InstalledExtension>  $entry
     * @return Option<DomainSwitchData>
     */
    private function switchOf(Extension $extension, Option $run = new None(), Option $entry = new None()): Option
    {
        if ($run->isDefined()) {
            return new None();
        }

        return $this->switches->of($extension, $entry);
    }
}
