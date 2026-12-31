<?php

declare(strict_types=1);

namespace Domain\Metrics\Data;

use App\Enums\Icon;
use App\Http\Data\PageActionData;
use App\Http\Data\RecordActionsData;
use Domain\Metrics\Commands\DeleteMetric\DeleteMetricCommand;
use Domain\Metrics\Models\Metric;

/**
 * A metric's actions in its list item's menu and on its page.
 */
final class MetricActionsData extends RecordActionsData
{
    /**
     * Deleting the metric.
     */
    public static function fromMetric(Metric $metric): RecordActionsData
    {
        return self::of([])->withDeleteAction(self::deletionOf($metric));
    }

    /**
     * Deleting the metric, which its name confirms.
     */
    public static function deletionOf(Metric $metric): PageActionData
    {
        $question = __('metrics.actions.delete_question');
        $notice = __('metrics.actions.deleted');

        return PageActionData::deleteThrough(DeleteMetricCommand::class, $metric->id, $question, $notice)
            ->named(__('metrics.actions.delete'))
            ->withIcon(Icon::Delete)
            ->withConfirmLine($metric->name)
            ->withConfirmLabel(__('core.frontend.words.delete'));
    }
}
