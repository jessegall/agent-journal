<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Extensions\Commands\DeleteKeptData\DeleteKeptDataCommand;
use App\Engine\Extensions\Commands\InstallExtension\InstallExtensionCommand;
use App\Engine\Extensions\Commands\UninstallExtension\UninstallExtensionCommand;
use App\Engine\Extensions\ExtensionInstallSupport;
use App\Engine\Extensions\Models\Extension;
use App\Engine\Extensions\Models\ExtensionVersion;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Data\CreationFieldData;
use App\Http\Data\CreationFormData;
use App\Http\Data\CreationOptionData;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\ExtensionActionsData;
use App\Http\Data\PageActionData;
use App\Http\Enums\ExtensionDataChoice;
use Illuminate\Support\Arr;

/**
 * Reads what an owner can do with an extension: uninstall it, or delete its kept data or install it again.
 */
final readonly class ExtensionActionsReader
{
    public function __construct(
        private ExtensionInstallSupport $support,
    ) {}

    /**
     * The actions of the extension; none where this journal cannot install and uninstall.
     *
     * @param  Extension  $extension
     * @param  array<string, int>  $counts  the rows of each of its tables, by the name without the prefix
     * @param  bool  $isInstalled
     * @param  Option<ExtensionVersion>  $again  the version installed last
     * @return ExtensionActionsData
     */
    public function of(
        Extension $extension,
        array $counts,
        bool $isInstalled,
        Option $again = new None(),
    ): ExtensionActionsData {
        if ($this->support->unsupportedReason()->isDefined()) {
            return ExtensionActionsData::from();
        }

        if ($isInstalled) {
            return self::actionsOf([$this->uninstallOf($extension, $counts)]);
        }

        if (! $extension->hasKeptData()) {
            return ExtensionActionsData::from();
        }

        return self::actionsOf([...$this->installAgainOf($extension, $again), $this->deleteOf($extension, $counts)]);
    }

    /**
     * How many rows each table holds, such as "2 teams, 14 goals".
     *
     * @param  array<string, int>  $counts
     * @return string
     */
    public static function countsLineOf(array $counts): string
    {
        return implode(', ', self::countsOf($counts));
    }

    /**
     * Each table's rows as words, such as 14 goals.
     *
     * @param  array<string, int>  $counts
     * @return list<string>
     */
    private static function countsOf(array $counts): array
    {
        return array_map(
            static fn (string $name, int $amount): string => "{$amount} {$name}",
            array_keys($counts),
            array_values($counts),
        );
    }

    /**
     * @param  list<array{string, CreationFormData, bool}>  $found  each button's label, form and whether it destroys
     * @return ExtensionActionsData
     */
    private static function actionsOf(array $found): ExtensionActionsData
    {
        $buttons = array_map(self::buttonOf(...), $found);

        return ExtensionActionsData::from([
            'buttons' => $buttons,
            'forms' => array_column($found, 1),
        ]);
    }

    /**
     * @param  array{string, CreationFormData, bool}  $action
     * @return PageActionData
     */
    private static function buttonOf(array $action): PageActionData
    {
        [$label, $form, $destroys] = $action;
        $button = PageActionData::dialog($label, $form->dialog);

        if ($destroys) {
            return $button->asDangerous();
        }

        return $button;
    }

    /**
     * @param  Extension  $extension
     * @param  array<string, int>  $counts
     * @return array{string, CreationFormData, bool}
     */
    private function uninstallOf(Extension $extension, array $counts): array
    {
        $title = $extension->title->getOrElse($extension->package);

        $choice = CreationFieldData::cards(
            'dataChoice',
            __('core.pages.settings.extensions.uninstall.data'),
            [
                CreationOptionData::from([
                    'value' => ExtensionDataChoice::Keep->value,
                    'label' => __('core.pages.settings.extensions.uninstall.keep'),
                    'note' => $this->keptLineOf($counts),
                ]),
                CreationOptionData::from([
                    'value' => ExtensionDataChoice::Delete->value,
                    'label' => __('core.pages.settings.extensions.uninstall.delete'),
                    'note' => $this->goesLineOf($counts),
                    'dangerSubmit' => __('core.pages.settings.extensions.uninstall.submit_delete'),
                ]),
            ],
            ExtensionDataChoice::Keep->value,
        );

        $backup = $this->backupField()->enabledWhile('dataChoice', ExtensionDataChoice::Delete->value);

        $form = CreationFormData::of(
            DialogReferenceData::to(UninstallExtensionCommand::class)->for($extension->id),
            __('core.pages.settings.extensions.uninstall.title', ['name' => $title]),
            [$choice, $backup, $this->passwordField()],
            __('core.pages.settings.extensions.uninstall.submit'),
            route('settings.extensions.uninstall', ['extension' => $extension->id]),
            new Some(__('core.pages.settings.extensions.not_undone')),
        );

        return [__('core.pages.settings.extensions.uninstall.button'), $form, true];
    }

    /**
     * @param  Extension  $extension
     * @param  array<string, int>  $counts
     * @return array{string, CreationFormData, bool}
     */
    private function deleteOf(Extension $extension, array $counts): array
    {
        $title = $extension->title->getOrElse($extension->package);

        $form = CreationFormData::of(
            DialogReferenceData::to(DeleteKeptDataCommand::class)->for($extension->id),
            __('core.pages.settings.extensions.delete_data.title', ['name' => $title]),
            [$this->backupField(), $this->passwordField()],
            __('core.pages.settings.extensions.delete_data.submit'),
            route('settings.extensions.delete-data', ['extension' => $extension->id]),
            new Some($this->goesLineOf($counts)),
        )->asDangerous();

        return [__('core.pages.settings.extensions.delete_data.button'), $form, true];
    }

    /**
     * The version that was installed last with success; none when it is gone.
     *
     * @param  Extension  $extension
     * @return Option<ExtensionVersion>
     */
    public function lastInstalledOf(Extension $extension): Option
    {
        return ExtensionVersion::query()
            ->select(['id', 'refusals'])
            ->whereKey($extension->installed_version_id)->option();
    }

    /**
     * The button that installs that version again; none when there is none or it does not fit.
     *
     * @param  Extension  $extension
     * @param  Option<ExtensionVersion>  $again
     * @return list<array{string, CreationFormData, bool}>
     */
    private function installAgainOf(Extension $extension, Option $again = new None()): array
    {
        $version = $again->filter(static fn (ExtensionVersion $found): bool => $found->refusals === []);

        if ($version->isEmpty()) {
            return [];
        }

        $title = $extension->title->getOrElse($extension->package);

        $form = CreationFormData::of(
            DialogReferenceData::to(InstallExtensionCommand::class)->for($extension->id),
            __('core.pages.settings.extensions.install_title', ['name' => $title]),
            [$this->passwordField()],
            __('core.pages.settings.extensions.install'),
            route('settings.extensions.install', ['version' => $version->get()->id]),
        );

        return [[__('core.pages.settings.extensions.install_again'), $form, false]];
    }

    /**
     * @param  array<string, int>  $counts
     * @return string
     */
    private function keptLineOf(array $counts): string
    {
        $rows = Arr::join(self::countsOf($counts), ', ', __('core.pages.settings.extensions.uninstall.and'));

        return trans_choice('core.pages.settings.extensions.uninstall.keep_note', count($counts), ['rows' => $rows]);
    }

    /**
     * @param  array<string, int>  $counts
     * @return string
     */
    private function goesLineOf(array $counts): string
    {
        return trans_choice('core.pages.settings.extensions.uninstall.goes', count($counts), [
            'rows' => self::countsLineOf($counts),
            'count' => count($counts),
        ]);
    }

    /**
     * The switch that asks for a backup first.
     */
    private function backupField(): CreationFieldData
    {
        return CreationFieldData::switchLine('backup', __('core.pages.settings.extensions.uninstall.backup'), true);
    }

    /**
     * The field that asks for the password.
     */
    private function passwordField(): CreationFieldData
    {
        return CreationFieldData::password('password', __('core.pages.settings.danger.password_label'));
    }
}
