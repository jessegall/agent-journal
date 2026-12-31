<?php

declare(strict_types=1);

namespace Domain\Plugins\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Docker\Exceptions\ImageBuildFailed;
use Domain\Plugins\Dashboards\DashboardPosition;
use Illuminate\Support\Number;

/**
 * Thrown when what a plugin printed is no dashboard the journal can show.
 */
final class DashboardRefused extends DomainRefusal
{
    /**
     * That the plugin printed no JSON.
     */
    public static function notJson(): self
    {
        return new self('dashboard.not_json', __('plugins.dashboard.refused.not_json'));
    }

    /**
     * That the dashboard has a version that came after this journal.
     */
    public static function newer(): self
    {
        return new self('dashboard.newer', __('plugins.dashboard.refused.newer'));
    }

    /**
     * That the dashboard is larger than the journal keeps.
     */
    public static function tooLarge(int $bytes, int $limit): self
    {
        return new self('dashboard.too_large', __('plugins.dashboard.refused.too_large', [
            'size' => Number::fileSize($bytes, maxPrecision: 1),
            'limit' => Number::fileSize($limit, maxPrecision: 1),
        ]));
    }

    /**
     * That the plugin is off, or its release shows no dashboard.
     */
    public static function unavailable(): self
    {
        return new self('dashboard.unavailable', __('plugins.dashboard.refused.unavailable'));
    }

    /**
     * That the command reads the project, and no check copied the project yet.
     */
    public static function notChecked(): self
    {
        return new self('dashboard.not_checked', __('plugins.dashboard.refused.not_checked'));
    }

    /**
     * That the image the command runs on could not be built.
     */
    public static function notStarted(ImageBuildFailed $failure): self
    {
        return new self('dashboard.not_started', __('plugins.dashboard.refused.not_started'), previous: $failure);
    }

    /**
     * That the plugin itself was refused, for the same reason.
     */
    public static function refusedWith(PluginRefused $refused): self
    {
        return new self('dashboard.refused', $refused->getMessage(), previous: $refused);
    }

    /**
     * That the command did not end in time.
     */
    public static function outOfTime(): self
    {
        return new self('dashboard.out_of_time', __('plugins.dashboard.refused.out_of_time'));
    }

    /**
     * That the command failed, with its own last errors.
     */
    public static function failed(string $errors): self
    {
        return new self('dashboard.failed', __('plugins.dashboard.refused.failed', ['errors' => $errors]));
    }

    /**
     * That a value has another shape than the journal can show.
     */
    public static function wrongAt(DashboardPosition $position): self
    {
        return new self('dashboard.wrong_value', __('plugins.dashboard.refused.wrong_value', [
            'block' => $position->block,
            'path' => $position->path(),
        ]));
    }

    /**
     * That a list or a map holds more entries than the journal shows.
     *
     * @param  DashboardPosition  $position
     * @param  array<mixed>  $entries
     * @param  int  $limit
     * @return self
     */
    public static function tooManyEntriesAt(DashboardPosition $position, array $entries, int $limit): self
    {
        return self::tooManyAt($position, count($entries), $limit);
    }

    /**
     * That a list or a text holds more than the journal shows.
     */
    public static function tooManyAt(DashboardPosition $position, int $count, int $limit): self
    {
        return new self('dashboard.too_many', __('plugins.dashboard.refused.too_many', [
            'block' => $position->block,
            'path' => $position->path(),
            'count' => Number::format($count),
            'limit' => Number::format($limit),
        ]));
    }
}
