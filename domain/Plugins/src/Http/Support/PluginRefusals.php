<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Responses\Contracts\PageActionResponder;
use Closure;
use Domain\Plugins\Data\PluginRefusalData;
use Domain\Plugins\Exceptions\PluginRefused;
use Illuminate\Http\RedirectResponse;

/**
 * Runs a change of a plugin for a page and, when it is refused, goes back to the page with why, which the page shows in
 * its place and not as a toast.
 */
final readonly class PluginRefusals
{
    /**
     * The flash value the pages of the plugins read a refusal from.
     */
    public const string VALUE_NAME = 'pluginRefusal';

    public function __construct(private PageActionResponder $responder) {}

    /**
     * The answer of the change, or back to the page with why it was refused; a source that cannot be reached is named.
     *
     * @param  Closure(): RedirectResponse  $change
     * @param  Option<string>  $source
     */
    public function answerOf(Closure $change, Option $source = new None()): RedirectResponse
    {
        try {
            return $change();
        } catch (PluginRefused $refused) {
            return $this->responder->backWithValue(self::VALUE_NAME, self::wordsOf($refused, $source));
        }
    }

    /**
     * The refusal in a few words with what it is about.
     *
     * @param  Option<string>  $source
     */
    public static function wordsOf(PluginRefused $refused, Option $source = new None()): PluginRefusalData
    {
        $subject = $refused->subject->getOrElse('');
        $place = $source->getOrElse('');

        [$title, $detail] = match ($refused->refusal) {
            'plugin.unreachable' => [__('plugins.refusals.unreachable'), $place],
            'plugin.redirected' => [__('plugins.refusals.redirected'), $place],
            'plugin.not_https' => [__('plugins.refusals.not_https'), __('plugins.refusals.not_https_line')],
            'plugin.revision_moved' => [__('plugins.refusals.revision_moved'), $place],
            'plugin.folder_refused' => [__('plugins.refusals.folder_refused'), $subject],
            'plugin.invalid_list' => [__('plugins.refusals.invalid_list'), __('plugins.refusals.invalid_list_line')],
            'plugin.not_plain_file' => [__('plugins.refusals.not_plain_file'), $subject],
            'plugin.missing_file' => [__('plugins.refusals.missing_file'), $subject],
            'plugin.unsafe_path' => [__('plugins.refusals.unsafe_path'), $subject],
            'plugin.duplicate_file' => [__('plugins.refusals.duplicate_file'), $subject],
            'plugin.unknown_permission' => [__('plugins.refusals.unknown_permission'), $subject],
            'plugin.unknown_field' => [__('plugins.refusals.unknown_field'), $subject],
            'plugin.invalid_setting' => [__('plugins.refusals.invalid_setting'), $subject],
            'plugin.too_large' => [__('plugins.refusals.too_large'), ''],
            'plugin.digest_changed' => [__('plugins.refusals.digest_changed'), $subject],
            'plugin.grant_moved' => [__('plugins.refusals.grant_moved'), $place],
            'plugin.not_approved' => [__('plugins.states.not_approved'), $subject],
            'plugin.grant_expanded' => [__('plugins.refusals.grant_expanded'), $place],
            default => [__('plugins.refusals.other'), $refused->getMessage()],
        };

        $isWarning = in_array(
            $refused->refusal,
            ['plugin.revision_moved', 'plugin.digest_changed', 'plugin.grant_moved', 'plugin.grant_expanded'],
            true,
        );

        return PluginRefusalData::from([
            'title' => $title,
            'detail' => $detail,
            'isWarning' => $isWarning,
        ]);
    }
}
