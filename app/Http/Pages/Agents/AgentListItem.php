<?php

declare(strict_types=1);

namespace App\Http\Pages\Agents;

use App\Agents\Models\Agent;
use App\Drivers\DriverService;
use App\Http\Navigation\Enums\Icon;
use App\Http\Pages\ListPage\Data\ListPageRowData;

/**
 * How an agent shows in every list, menu and dropdown: its name, and the driver, model and project it works with now.
 */
final readonly class AgentListItem
{
    public const string NO_PROJECT = 'No project';

    public const string SEPARATOR = ' · ';

    public function __construct(private DriverService $drivers) {}

    public function of(Agent $agent, string|null $href = null): ListPageRowData
    {
        $resource = $agent->asResource();
        $line = $this->lineOf($agent);

        return new ListPageRowData($resource->id, $resource->name, $line, $href, Icon::Profiles);
    }

    /**
     * The project the agent works in, or that it has none.
     */
    public function projectOf(Agent $agent): string
    {
        return $agent->project->label ?? self::NO_PROJECT;
    }

    private function lineOf(Agent $agent): string
    {
        $project = $this->projectOf($agent);
        $session = $agent->latestSession;

        if ($session === null) {
            return $project;
        }

        $resource = $session->asResource();
        $driver = $this->drivers->get($resource->driverKey)->label();

        return implode(self::SEPARATOR, [$driver, $resource->model, $project]);
    }
}
