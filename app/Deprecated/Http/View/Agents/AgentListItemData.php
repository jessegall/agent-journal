<?php

declare(strict_types=1);

namespace App\Deprecated\Http\View\Agents;

use App\Agents\Models\Agent;
use App\Deprecated\Drivers\DriverService;
use App\Engine\Pages\Enums\Icon;
use App\Deprecated\Http\Pages\Agents\AgentGeneralPage;
use App\Deprecated\Http\Pages\ListPage\Data\ListPageItemData;

/**
 * How an agent shows in every list, menu and dropdown: its name, and the driver, model and project it works with now.
 *
 * @deprecated
 */
final class AgentListItemData extends ListPageItemData
{
    public const string NO_PROJECT = 'No project';

    public const string SEPARATOR = ' · ';

    /**
     * The agent's line in a list, linking to its own page.
     */
    public static function fromAgent(Agent $agent, DriverService $drivers): self
    {
        $resource = $agent->asResource();
        $line = self::lineOf($agent, $drivers);
        $href = route(AgentGeneralPage::ROUTE, ['agent' => $agent->id], false);

        return new self($resource->id, $resource->name, $line, $href, Icon::Agents);
    }

    /**
     * The project the agent works in, or that it has none.
     */
    public static function projectOf(Agent $agent): string
    {
        return $agent->project->label ?? self::NO_PROJECT;
    }

    private static function lineOf(Agent $agent, DriverService $drivers): string
    {
        $project = self::projectOf($agent);
        $session = $agent->latestSession;

        if ($session === null) {
            return $project;
        }

        $resource = $session->asResource();
        $driver = $drivers->get($resource->driverKey)->label();

        return implode(self::SEPARATOR, [$driver, $resource->model, $project]);
    }
}
