<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Engine\Data\JournalData;
use App\Engine\Settings\Commands\ResetSettings\ResetSettingsCommand;
use App\Engine\Settings\Data\SettingData;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\PageActionData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The settings of the open section that differ from their default: how many, such as 2 changed, and Reset all, which
 * confirms first and puts each back to its default.
 */
#[TypeScript]
final class ChangedSettingsData extends JournalData
{
    public function __construct(
        public readonly string $text,
        public readonly PageActionData $resetAll,
    ) {}

    /**
     * The count of the changed settings and the action that resets them.
     *
     * @param  list<SettingData>  $changed
     * @return self
     */
    public static function ofSettings(array $changed): self
    {
        $count = count($changed);
        $keys = array_column($changed, 'key');
        $notice = trans_choice('core.pages.settings.reset_all.notice', $count, ['count' => $count]);

        $address = ReaderActionAddress::withoutRecord(ResetSettingsCommand::class, [
            'keys' => $keys,
            'notice' => $notice,
        ]);

        $label = __('core.pages.settings.reset_all.label');
        $confirm = trans_choice('core.pages.settings.reset_all.confirm', $count, ['count' => $count]);

        return self::from([
            'text' => trans_choice('core.pages.settings.changed_count', $count, ['count' => $count]),
            'resetAll' => PageActionData::post($label, $address)->withConfirm($confirm),
        ]);
    }
}
