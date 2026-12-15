<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use App\Engine\SystemBridge\SystemBridge;
use App\Http\Pages\Setups\Data\SetupOptionData;
use Domain\Projects\Enums\FolderLinkWay;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The step that chooses a project's folder on this machine, in the setup and in the add project dialog: whether the
 * system bridge shows the machine's folders, the folder its picker starts in, and its texts.
 */
#[TypeScript]
final class FolderPickerData extends JournalData
{
    #[Computed]
    public string $bridgeNote {
        get => __('projects.pages.setups.folder.bridge_note');
    }

    #[Computed]
    public string $pickerTitle {
        get => __('projects.pages.setups.folder.picker_title');
    }

    #[Computed]
    public string $searchLabel {
        get => __('projects.pages.setups.folder.search_label');
    }

    #[Computed]
    public string $loadingText {
        get => __('projects.pages.setups.folder.loading_text');
    }

    #[Computed]
    public string $emptyText {
        get => __('projects.pages.setups.folder.empty_text');
    }

    #[Computed]
    public string $noChosenText {
        get => __('projects.pages.setups.folder.no_chosen_text');
    }

    #[Computed]
    public string $selectLabel {
        get => __('projects.pages.setups.folder.select_label');
    }

    #[Computed]
    public string $cancelLabel {
        get => __('projects.pages.setups.folder.cancel_label');
    }

    #[Computed]
    public string $tryAgainLabel {
        get => __('projects.pages.setups.folder.try_again_label');
    }

    /**
     * The line above the picker's folders.
     */
    #[Computed]
    public string $rootLabel {
        get => __('projects.pages.setups.folder', ['home_folder' => $this->homeFolder]);
    }

    /**
     * @param  bool  $isBridgeOn  whether the system bridge shares the machine's folders, so the picker can show them
     * @param  bool  $isBridgeOffered  whether the bridge can be turned on, which it never can on a server
     * @param  string  $homeFolder  the folder the picker starts in, as the machine names it
     */
    public function __construct(
        public readonly bool $isBridgeOn,
        public readonly bool $isBridgeOffered,
        public readonly string $homeFolder,
    ) {}

    /**
     * The picker of the machine the system bridge reaches.
     */
    public static function of(SystemBridge $bridge): self
    {
        return self::from([
            'isBridgeOn' => $bridge->isOn(),
            'isBridgeOffered' => $bridge->isOffered(),
            'homeFolder' => $bridge->homeFolder(),
        ]);
    }

    /**
     * The step's title.
     */
    public static function title(): string
    {
        return __('projects.pages.setups.folder.title');
    }

    /**
     * The line under the step's title.
     */
    public static function line(): string
    {
        return __('projects.pages.setups.folder.line');
    }

    /**
     * The cards of the ways to choose the folder: the picker while the bridge is on, and the command.
     *
     * @return list<SetupOptionData>
     */
    public function wayOptions(): array
    {
        if (! $this->isBridgeOn) {
            return [
                self::optionOf(FolderLinkWay::Command),
            ];
        }

        return [
            self::optionOf(FolderLinkWay::Picker),
            self::optionOf(FolderLinkWay::Command),
        ];
    }

    /**
     * The card of a way to link the folder.
     */
    private static function optionOf(FolderLinkWay $way): SetupOptionData
    {
        return SetupOptionData::forChoice($way->value, $way->icon(), $way->title(), $way->line());
    }
}
