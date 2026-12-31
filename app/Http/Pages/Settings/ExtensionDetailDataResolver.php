<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Engine\Extensions\Commands\LookForNewVersion\LookForNewVersionCommand;
use App\Engine\Extensions\Data\ExtensionFacts;
use App\Engine\Extensions\Data\ExtensionMenuRowData;
use App\Engine\Extensions\Dto\InstalledExtension;
use App\Engine\Extensions\ExtensionDataReader;
use App\Engine\Extensions\ExtensionList;
use App\Engine\Extensions\Models\Extension;
use App\Engine\Extensions\Models\ExtensionVersion;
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
use App\Http\Support\ExtensionFrames;
use App\Http\Support\ExtensionRunReader;
use App\Http\Support\ExtensionSetupReader;
use App\Http\Support\ExtensionSwitchReader;
use Illuminate\Routing\Router;
use Illuminate\Support\Carbon;
use App\Http\Support\ExtensionUpdateReader;
use Illuminate\Support\Number;
use Override;

/**
 * The version of the extension of the address that runs, its data and what can be done with it.
 *
 * @implements PageResolver<ExtensionDetailData>
 */
final readonly class ExtensionDetailDataResolver implements PageResolver, PlacedResolver
{
    public function __construct(
        private SettingExtensionRequest $request,
        private ExtensionList $list,
        private ExtensionFrames $frames,
        private Router $router,
        private ExtensionSwitchReader $switches,
        private ExtensionDataReader $data,
        private ExtensionActionsReader $actions,
        private ExtensionSetupReader $setups,
        private ExtensionRunReader $runs,
        private ExtensionUpdateReader $updates,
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

        $isInstalled = $entry->isDefined();
        $isSettled = $isInstalled && ! $isUnderWay;
        $runs = $isSettled ? $version : new None();

        return ExtensionDetailData::from([
            'frame' => $this->frames->frameOf($extension, $facts, version: $version),
            'switch' => $switch,
            'actions' => $shownActions,
            'notice' => $this->noticeOf($extension),
            'switchWord' => $switch->map(self::wordOf(...)),
            'openHref' => $this->openHrefOf($facts, $isInstalled, $switch),
            'openLabel' => __('core.pages.settings.extensions.open'),
            'installedLine' => $version->flatMap(self::installedLineOf(...)),
            'dataTitle' => __('core.pages.settings.extensions.data_title'),
            'dataLine' => $this->dataLineOf($extension, $counts),
            'uninstallName' => __('core.pages.settings.extensions.uninstall.name'),
            'uninstallLine' => __('core.pages.settings.extensions.uninstall.line'),
            'isInstalled' => $isInstalled,
            'setup' => $this->setupRowOf($extension, $switch),
            'run' => $run,
            'listHref' => route('settings.extensions', [], false),
            'goneNotice' => $this->goneNoticeOf($extension),
            'copyLabel' => __('core.pages.settings.extensions.run.copy'),
            'newLine' => $this->newLineOf($extension, $runs),
            'update' => $this->updates->buttonOf($extension, $runs),
            'lookNow' => $this->lookNowOf($extension, $isSettled),
        ]);
    }

    /**
     * Its first page in the menu; none while it is off or not installed, and for one without such a page.
     *
     * @param  ExtensionFacts  $facts
     * @param  bool  $isInstalled
     * @param  Option<DomainSwitchData>  $switch
     * @return Option<string>
     */
    private function openHrefOf(ExtensionFacts $facts, bool $isInstalled, Option $switch = new None()): Option
    {
        $isOff = $switch->filter(static fn (DomainSwitchData $found): bool => ! $found->isOn)->isDefined();

        if (! $isInstalled || $isOff) {
            return new None();
        }

        $row = array_find(
            $facts->navigation,
            fn (ExtensionMenuRowData $row): bool => $this->router->has($row->route),
        );

        return Option::fromValue($row)->map(
            static fn (ExtensionMenuRowData $found): string => route($found->route, [], false),
        );
    }

    /**
     * How long ago the owner installed it.
     *
     * @param  ExtensionVersion  $version
     * @return Option<string>
     */
    private static function installedLineOf(ExtensionVersion $version): Option
    {
        return Option::fromValue($version->approved_at)->map(static fn (Carbon $at): string => __(
            'core.pages.settings.extensions.installed_ago',
            ['ago' => $at->diffForHumans()],
        ));
    }

    /**
     * The rows of its tables with the room they take.
     *
     * @param  Extension  $extension
     * @param  array<string, int>  $counts
     * @return string
     */
    private function dataLineOf(Extension $extension, array $counts): string
    {
        $size = $this->data->sizeOf($extension);

        if ($counts === [] || $size->tables === 0) {
            return __('core.pages.settings.extensions.data_none');
        }

        return __('core.pages.settings.extensions.data_line', [
            'rows' => ExtensionActionsReader::countsLineOf($counts),
            'size' => Number::fileSize($size->bytes),
        ]);
    }

    /**
     * That a newer version is there, or that a pressed look could not read the repository.
     *
     * @param  Extension  $extension
     * @param  Option<ExtensionVersion>  $running
     * @return Option<string>
     */
    private function newLineOf(Extension $extension, Option $running = new None()): Option
    {
        if ($extension->newest_unreachable) {
            return new Some(__('core.pages.settings.extensions.couldnt_look'));
        }

        return $this->updates->lineOf($extension, $running);
    }

    /**
     * The press that looks for a newer version; none for one that is not installed or is being changed.
     *
     * @param  Extension  $extension
     * @param  bool  $isSettled
     * @return Option<PageActionData>
     */
    private function lookNowOf(Extension $extension, bool $isSettled): Option
    {
        return Option::when($isSettled, static fn (): PageActionData => PageActionData::ofCommand(
            __('core.pages.settings.extensions.look_now'),
            LookForNewVersionCommand::class,
            $extension->id,
        ));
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
        $name = ExtensionFrames::nameOf($extension);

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

        $fault = $this->list->installedAs($extension->package)->flatMap(
            static fn (InstalledExtension $entry): Option => $entry->leftOut,
        );

        if ($fault->isDefined()) {
            return $fault->map(static fn (string $missing): string => __(
                'core.pages.settings.extensions.status.doesnt_fit',
                ['missing' => $missing],
            ));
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
