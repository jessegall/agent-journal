<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Support;

use App\Engine\Options\Option;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Plugins\Models\ProjectPlugin;
use Domain\Projects\Contracts\WorkingProjectReader;

/**
 * Finds the dashboards of the projects the agents of a chat work in.
 */
final readonly class ChatDashboardFinder
{
    public function __construct(private WorkingProjectReader $working, private DashboardChoiceFinder $choices) {}

    /**
     * The choice behind each dashboard, one for each plugin; the inbox comes with its members.
     *
     * @param  InboxContract  $inbox
     * @return list<ProjectPlugin>
     */
    public function choicesIn(InboxContract $inbox): array
    {
        $choices = [];

        foreach ($this->projectIdsOf($inbox) as $projectId) {
            foreach ($this->choices->choicesOf($projectId) as $choice) {
                $choices[$choice->plugin_id] ??= $choice;
            }
        }

        return array_values($choices);
    }

    /**
     * The choice behind the dashboard of the plugin; none when no agent of the chat works in a project that has it.
     *
     * @param  InboxContract  $inbox
     * @param  string  $pluginId
     * @return Option<ProjectPlugin>
     */
    public function choiceIn(InboxContract $inbox, string $pluginId): Option
    {
        return Option::fromValue(array_column($this->choicesIn($inbox), null, 'plugin_id')[$pluginId] ?? null);
    }

    /**
     * The projects the agents of the chat work in, each once.
     *
     * @param  InboxContract  $inbox
     * @return list<string>
     */
    private function projectIdsOf(InboxContract $inbox): array
    {
        $memberIds = $inbox->memberActorIds();
        $projectIds = $this->working->projectsOf($memberIds);
        $inOrder = [];

        // In the order of the members, as the first project that has a plugin gives its dashboard.
        foreach ($memberIds as $memberId) {
            foreach (Option::fromArraysValue($projectIds, $memberId) as $projectId) {
                $inOrder[] = $projectId;
            }
        }

        return array_values(array_unique($inOrder));
    }
}
