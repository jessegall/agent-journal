<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Engine\Data\JournalData;
use App\Engine\Settings\Commands\ResetSettings\ResetSettingsCommand;
use App\Engine\Settings\Data\SettingData;
use App\Engine\Updates\Commands\RequestFactoryReset\RequestFactoryResetCommand;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\PageActionData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Danger section at the end of the System page: the actions that cannot be undone, each of which asks first.
 */
#[TypeScript]
final class DangerSectionData extends JournalData
{
    /**
     * @param  string  $title
     * @param  list<DangerActionData>  $actions
     */
    public function __construct(
        public readonly string $title,
        #[DataCollectionOf(DangerActionData::class)]
        public readonly array $actions,
    ) {}

    /**
     * The section for the journal's settings: Reset all settings, then Factory reset.
     *
     * @param  list<SettingData>  $settings
     * @return self
     */
    public static function ofSettings(array $settings): self
    {
        return self::from([
            'title' => __('core.pages.settings.danger.title'),
            'actions' => [
                self::resetSettingsOf($settings),
                self::factoryReset(),
            ],
        ]);
    }

    /**
     * Reset all settings: every setting goes back to its default.
     *
     * @param  list<SettingData>  $settings
     * @return DangerActionData
     */
    private static function resetSettingsOf(array $settings): DangerActionData
    {
        $keys = array_column($settings, 'key');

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
    private static function factoryReset(): DangerActionData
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
