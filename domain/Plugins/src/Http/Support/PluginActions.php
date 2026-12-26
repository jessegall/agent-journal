<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Support;

use App\Enums\Icon;
use App\Http\Data\PageActionData;
use Domain\Plugins\Commands\DeletePlugin\DeletePluginCommand;
use Domain\Plugins\Models\Plugin;

/**
 * The actions offered on the plugin's page and in its menu.
 */
final class PluginActions
{
    /**
     * The delete action with a summary of the records it removes.
     */
    public static function deletionOf(Plugin $plugin): PageActionData
    {
        $name = $plugin->displayName();
        $projects = $plugin->projectPlugins()->count();
        $checks = $plugin->checkRuns()->count();
        $findings = (int) $plugin->checkRuns()->sum('findings_count');

        $question = __('plugins.delete.question', ['name' => $name]);
        $notice = __('plugins.delete.done');

        $summary = implode(' · ', [
            trans_choice('plugins.delete.projects', $projects),
            trans_choice('plugins.delete.checks', $checks),
            trans_choice('plugins.delete.findings', $findings),
        ]);

        return PageActionData::deleteThrough(DeletePluginCommand::class, $plugin->id, $question, $notice)
            ->withIcon(Icon::Delete)
            ->withConfirmLine($summary);
    }
}
