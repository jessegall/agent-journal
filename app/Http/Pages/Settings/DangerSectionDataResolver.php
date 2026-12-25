<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Engine\Settings\Commands\ResetSettings\ResetSettingsCommand;
use App\Engine\Settings\Contracts\Settings;
use App\Engine\Settings\InstallationName;
use App\Engine\Updates\Commands\RequestFactoryReset\RequestFactoryResetCommand;
use App\Engine\Updates\Commands\RequestUninstall\RequestUninstallCommand;
use App\Engine\Updates\Contracts\UpdateFolder;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\CreationFieldData;
use App\Http\Data\CreationFormData;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\PageActionData;
use App\Http\Pages\Contracts\PageResolver;
use Override;

/**
 * Builds the Danger section of the System page: Reset all settings, Factory reset and Uninstall journal.
 *
 * @implements PageResolver<DangerSectionData>
 */
final readonly class DangerSectionDataResolver implements PageResolver
{
    public function __construct(
        private Settings $settings,
        private UpdateFolder $folder,
        private InstallationName $journalName,
    ) {}

    /**
     * The section with its three actions and the dialogs of the reset and the uninstall.
     */
    #[Override]
    public function resolve(): DangerSectionData
    {
        return DangerSectionData::from([
            'title' => __('core.pages.settings.danger.title'),
            'actions' => [$this->resetSettings(), $this->factoryReset(), $this->uninstall()],
            'forms' => [$this->factoryResetForm(), $this->uninstallForm()],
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
     * Factory reset: opens the dialog in which the password is typed; everything in the journal is then deleted and it starts
     * again as a new installation.
     */
    private function factoryReset(): DangerActionData
    {
        $label = __('core.pages.settings.danger.factory_reset.label');
        $title = __('core.pages.settings.danger.factory_reset.title');
        $line = __('core.pages.settings.danger.factory_reset.line');
        $dialog = DialogReferenceData::to(RequestFactoryResetCommand::class);
        $action = PageActionData::dialog($label, $dialog)->asDangerous();

        return self::actionOf($title, $line, $action);
    }

    /**
     * The dialog of the factory reset: the password typed to confirm.
     */
    private function factoryResetForm(): CreationFormData
    {
        $dialogTitle = __('core.pages.settings.danger.factory_reset.confirm');
        $submit = __('core.pages.settings.danger.factory_reset.label');
        $address = route('settings.factory-reset');
        $dialog = DialogReferenceData::to(RequestFactoryResetCommand::class);

        return CreationFormData::of($dialog, $dialogTitle, [self::passwordField()], $submit, $address);
    }

    /**
     * The field for the user's own password.
     */
    private static function passwordField(): CreationFieldData
    {
        return CreationFieldData::password('password', __('core.pages.settings.danger.password_label'));
    }

    /**
     * Uninstall journal: opens the dialog in which the journal's name is typed; while the updater has not taken the
     * request, its line says the journal is being removed.
     */
    private function uninstall(): DangerActionData
    {
        $label = __('core.pages.settings.danger.uninstall.label');
        $title = __('core.pages.settings.danger.uninstall.title');
        $line = $this->uninstallLine();
        $dialog = DialogReferenceData::to(RequestUninstallCommand::class);
        $action = PageActionData::dialog($label, $dialog)->asDangerous();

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
     * The dialog of the uninstall: the journal's name and the password typed to confirm, and the switch that removes Docker too, offered
     * only while Docker holds nothing but this journal.
     */
    private function uninstallForm(): CreationFormData
    {
        $nameLabel = __('core.pages.settings.danger.uninstall.name_label', ['name' => $this->journalName->value()]);

        $fields = [
            CreationFieldData::text('name', $nameLabel, $this->journalName->value()),
            self::passwordField(),
            ...$this->dockerFields(),
        ];

        $dialogTitle = __('core.pages.settings.danger.uninstall.confirm', ['name' => $this->journalName->value()]);
        $submit = __('core.pages.settings.danger.uninstall.label');
        $address = route('settings.uninstall');
        $dialog = DialogReferenceData::to(RequestUninstallCommand::class);

        return CreationFormData::of($dialog, $dialogTitle, $fields, $submit, $address);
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

        return [CreationFieldData::toggle('docker', $label, false, $hint)];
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
