<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Engine\Settings\Commands\ResetSettings\ResetSettingsCommand;
use App\Engine\Settings\Settings;
use App\Engine\Updates\Commands\RequestFactoryReset\RequestFactoryResetCommand;
use App\Engine\Updates\UpdateFolder;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\CreationFieldData;
use App\Http\Data\CreationFormData;
use App\Http\Data\PageActionData;
use App\Http\Pages\Contracts\PageResolver;
use Illuminate\Container\Attributes\Config;
use Override;

/**
 * Builds the Danger section of the System page: Reset all settings, Factory reset and Uninstall journal.
 *
 * @implements PageResolver<DangerSectionData>
 */
final readonly class DangerSectionDataResolver implements PageResolver
{
    /**
     * The dialog the uninstall opens.
     */
    private const string UNINSTALL_DIALOG = 'settings.uninstall';

    public function __construct(
        private Settings $settings,
        private UpdateFolder $folder,
        #[Config('app.name')]
        private string $journalName,
    ) {}

    /**
     * The section with its three actions and the uninstall's dialog.
     */
    #[Override]
    public function resolve(): DangerSectionData
    {
        return DangerSectionData::from([
            'title' => __('core.pages.settings.danger.title'),
            'actions' => [
                $this->resetSettings(),
                $this->factoryReset(),
                $this->uninstall(),
            ],
            'forms' => [
                $this->uninstallForm(),
            ],
        ]);
    }

    /**
     * Reset all settings: every setting goes back to its default.
     */
    private function resetSettings(): DangerActionData
    {
        $keys = array_column($this->settings->all(), 'key');

        $address = ReaderActionAddress::withoutRecord(ResetSettingsCommand::class, [
            'keys' => $keys,
            'notice' => __('core.pages.settings.danger.reset_settings.notice'),
        ]);

        $label = __('core.pages.settings.danger.reset_settings.label');
        $confirm = __('core.pages.settings.danger.reset_settings.confirm');
        $title = __('core.pages.settings.danger.reset_settings.title');
        $line = __('core.pages.settings.danger.reset_settings.line');
        $action = PageActionData::post($label, $address)->withConfirm($confirm)->asDangerous();

        return self::actionOf($title, $line, $action);
    }

    /**
     * Factory reset: everything in the journal is deleted and it starts again as a new installation.
     */
    private function factoryReset(): DangerActionData
    {
        $address = ReaderActionAddress::withoutRecord(RequestFactoryResetCommand::class, [
            'notice' => __('core.pages.settings.danger.factory_reset.notice'),
        ]);

        $label = __('core.pages.settings.danger.factory_reset.label');
        $confirm = __('core.pages.settings.danger.factory_reset.confirm');
        $title = __('core.pages.settings.danger.factory_reset.title');
        $line = __('core.pages.settings.danger.factory_reset.line');
        $action = PageActionData::post($label, $address)->withConfirm($confirm)->asDangerous();

        return self::actionOf($title, $line, $action);
    }

    /**
     * Uninstall journal: opens the dialog that asks for the journal's name; while the updater has not taken the request,
     * its line says the journal is being removed.
     */
    private function uninstall(): DangerActionData
    {
        $label = __('core.pages.settings.danger.uninstall.label');
        $title = __('core.pages.settings.danger.uninstall.title');
        $line = $this->uninstallLine();
        $action = PageActionData::dialog($label, self::UNINSTALL_DIALOG)->asDangerous();

        return self::actionOf($title, $line, $action);
    }

    /**
     * What the uninstall removes, or that it is under way.
     */
    private function uninstallLine(): string
    {
        if ($this->folder->isUninstalling()) {
            return __('core.pages.settings.danger.uninstall.uninstalling');
        }

        return __('core.pages.settings.danger.uninstall.line');
    }

    /**
     * The dialog of the uninstall: the journal's name typed to confirm, and the switch that removes Docker too, offered
     * only while Docker holds nothing but this journal.
     */
    private function uninstallForm(): CreationFormData
    {
        $nameLabel = __('core.pages.settings.danger.uninstall.name_label', ['name' => $this->journalName]);

        $fields = [
            CreationFieldData::text('name', $nameLabel, $this->journalName),
            ...$this->dockerFields(),
        ];

        $dialogTitle = __('core.pages.settings.danger.uninstall.confirm', ['name' => $this->journalName]);
        $submit = __('core.pages.settings.danger.uninstall.label');
        $address = route('settings.uninstall');

        return CreationFormData::of(self::UNINSTALL_DIALOG, $dialogTitle, $fields, $submit, $address);
    }

    /**
     * The switch that removes Docker too, while Docker holds nothing but this journal; none otherwise.
     *
     * @return list<CreationFieldData>
     */
    private function dockerFields(): array
    {
        if (! $this->folder->isDockerAlone()) {
            return [];
        }

        $label = __('core.pages.settings.danger.uninstall.docker_label');
        $hint = __('core.pages.settings.danger.uninstall.docker_hint');

        return [
            CreationFieldData::toggle('docker', $label, false, $hint),
        ];
    }

    /**
     * One row of the section: its title, its line and its button.
     */
    private static function actionOf(string $title, string $line, PageActionData $action): DangerActionData
    {
        return DangerActionData::from([
            'title' => $title,
            'line' => $line,
            'action' => $action,
        ]);
    }
}
