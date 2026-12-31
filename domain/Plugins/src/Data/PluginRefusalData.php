<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Plugins\Exceptions\PluginRefused;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Why a change to a plugin was refused, as the page shows it in place: a few words, what they are about, and whether it
 * only warns that something changed meanwhile.
 */
#[TypeScript]
final class PluginRefusalData extends JournalData
{
    /**
     * @param  string  $title
     * @param  Option<string>  $detail
     * @param  bool  $isWarning
     */
    public function __construct(
        public readonly string $title,
        public readonly Option $detail,
        public readonly bool $isWarning,
    ) {}

    /**
     * The refusal in a few words with what it is about.
     *
     * @param  PluginRefused  $refused
     * @param  Option<string>  $source  where the package comes from, or the project
     * @return self
     */
    public static function of(PluginRefused $refused, Option $source): self
    {
        $subject = $refused->subject;

        [$title, $detail] = match ($refused->refusal) {
            'plugin.unreachable' => [__('plugins.refusals.unreachable'), $source],
            'plugin.redirected' => [__('plugins.refusals.redirected'), $source],
            'plugin.not_https' => [__('plugins.refusals.not_https'), __('plugins.refusals.not_https_line')],
            'plugin.revision_moved' => [__('plugins.refusals.revision_moved'), $source],
            'plugin.needs_update' => [__('plugins.refusals.needs_update'), new None()],
            'plugin.no_findings' => [__('plugins.refusals.no_findings'), new None()],
            'plugin.too_many_tasks' => [__('plugins.refusals.too_many_tasks'), new None()],
            'plugin.tasks_off' => [__('plugins.refusals.tasks_off'), new None()],
            'plugin.folder_refused' => [__('plugins.refusals.folder_refused'), $subject],
            'plugin.invalid_list' => [__('plugins.refusals.invalid_list'), __('plugins.refusals.invalid_list_line')],
            'plugin.not_plain_file' => [__('plugins.refusals.not_plain_file'), $subject],
            'plugin.missing_file' => [__('plugins.refusals.missing_file'), $subject],
            'plugin.unsafe_path' => [__('plugins.refusals.unsafe_path'), $subject],
            'plugin.duplicate_file' => [__('plugins.refusals.duplicate_file'), $subject],
            'plugin.unknown_permission' => [__('plugins.refusals.unknown_permission'), $subject],
            'plugin.unknown_field' => [__('plugins.refusals.unknown_field'), $subject],
            'plugin.invalid_setting' => [__('plugins.refusals.invalid_setting'), $subject],
            'plugin.too_large' => [__('plugins.refusals.too_large'), new None()],
            'plugin.digest_changed' => [__('plugins.refusals.digest_changed'), $subject],
            'plugin.grant_moved' => [__('plugins.refusals.grant_moved'), $source],
            'plugin.not_approved' => [__('plugins.states.not_approved'), $subject],
            'plugin.grant_expanded' => [__('plugins.refusals.grant_expanded'), $source],
            default => [__('plugins.refusals.other'), $refused->getMessage()],
        };

        $isWarning = in_array(
            $refused->refusal,
            ['plugin.revision_moved', 'plugin.digest_changed', 'plugin.grant_moved', 'plugin.grant_expanded'],
            true,
        );

        return self::from([
            'title' => $title,
            'detail' => $detail,
            'isWarning' => $isWarning,
        ]);
    }
}
