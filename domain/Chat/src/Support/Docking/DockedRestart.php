<?php

declare(strict_types=1);

namespace Domain\Chat\Support\Docking;

use App\Agents\Enums\RestartSetting;
use App\Agents\Enums\RestartStage;
use App\Agents\Models\AgentRestart;
use App\Http\Navigation\Enums\Icon;
use App\Processes\Enums\Tone;
use Domain\Chat\Contracts\Docking\CardContext;
use Domain\Chat\Contracts\Docking\Dockable;
use Domain\Chat\Dtos\DockDefinition;
use Domain\Chat\Enums\StateMark;
use Domain\Chat\Support\Cards\DockCard;
use Domain\Chat\Support\Cards\DockHeader;
use Domain\Chat\Support\Cards\DockIdentity;
use Domain\Chat\Support\Cards\StateLabel;
use Domain\Chat\Support\Cards\Subtitle;
use Illuminate\Support\Str;

/**
 * A restart of an agent as its chat shows it: which settings changed, and where the restart stands, with a spinner
 * while it goes on, a check once the agent works on the new settings and an alert with the reason when it failed.
 */
final readonly class DockedRestart implements Dockable
{
    public function __construct(private AgentRestart $restart) {}

    public function identifyFor(DockDefinition $definition): DockIdentity
    {
        return $definition->identity($this->restart->id);
    }

    public function composeDockCard(CardContext $context): DockCard
    {
        $labels = $this->restart->settings->map(fn (RestartSetting $setting) => $setting->label())->join(', ', ' and ');
        $title = Str::ucfirst("{$labels} change requested");
        $header = new DockHeader($title, Icon::Restart, $this->stateLabel());
        $parts = [];

        if ($this->restart->failure !== null) {
            $parts[] = new Subtitle('failure', $this->restart->failure);
        }

        return DockCard::ofParts($header, ...$parts);
    }

    private function stateLabel(): StateLabel
    {
        [$text, $tone, $mark] = match ($this->restart->stage) {
            RestartStage::Waiting => [
                'Waiting for the agent to stop',
                Tone::Note,
                StateMark::Busy,
            ],
            RestartStage::Stopping => [
                'Stopping the agent',
                Tone::Note,
                StateMark::Busy,
            ],
            RestartStage::Restarted => [
                'Working on the new settings',
                Tone::Good,
                StateMark::Done,
            ],
            RestartStage::Failed => [
                'Not restarted',
                Tone::Danger,
                StateMark::Failed,
            ],
        };

        return new StateLabel('state', $text, $tone, $mark);
    }
}
