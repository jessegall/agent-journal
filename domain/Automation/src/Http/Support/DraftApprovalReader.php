<?php

declare(strict_types=1);

namespace Domain\Automation\Http\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Enums\Icon;
use Domain\Automation\Contracts\Action;
use Domain\Automation\Data\ActionData;
use Domain\Automation\Data\AutomationApprovalData;
use Domain\Automation\Data\CheckTriggerData;
use Domain\Automation\Data\ChosenActionData;
use Domain\Automation\Dto\ActionForm;
use Domain\Automation\Enums\TriggerType;
use Domain\Automation\Models\AutomationDraft;
use Domain\Automation\Support\ActionRegistry;
use Domain\Automation\Support\AgentUsers;
use Domain\Automation\Support\ApprovalAccess;
use Domain\Automation\Support\CheckRunnerRegistry;
use Domain\Automation\Support\DraftDefinition;
use Domain\Automation\Support\DraftGapFinder;
use Domain\Automation\Support\ServiceRegistry;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * Reads what a draft an agent made or changed does beyond its chat, which its user approves by turning it on.
 */
final readonly class DraftApprovalReader
{
    public function __construct(
        private AgentUsers $agentUsers,
        private ApprovalAccess $approvalAccess,
        private ActionRegistry $actions,
        private CheckRunnerRegistry $runners,
        private AutomationHomePages $homes,
        private ServiceRegistry $services,
    ) {}

    /**
     * What the user approves; nothing for a draft no agent touched.
     *
     * @param  AutomationDraft  $draft
     * @param  Actor  $viewer
     * @return list<AutomationApprovalData>
     */
    public function approvalsOf(AutomationDraft $draft, Actor $viewer): array
    {
        if (! $this->agentUsers->isDraftOfAgent($draft)) {
            return [];
        }

        $definition = $draft->definition();

        return [
            ...$this->commandOf($definition),
            ...$this->outsideChatsOf($draft, $viewer),
            ...$this->outsideWorkOf($draft),
            ...$this->changesOf($draft),
        ];
    }

    /**
     * The command it runs.
     *
     * @param  DraftDefinition  $definition
     * @return list<AutomationApprovalData>
     */
    private function commandOf(DraftDefinition $definition): array
    {
        $target = RecordReference::findInText($definition->textOf('trigger.target'));

        if (! $definition->waitsFor(TriggerType::Check) || $target->isEmpty()) {
            return [];
        }

        $minutes = Option::fromArraysValue($definition->trigger(), 'everyMinutes')->getOrElse(0);

        $line = __('automation.approval.command_in', [
            'target' => $target->flatMap($this->runners->nameOf(...))->getOrElse(__('automation.restricted')),
            'interval' => CheckTriggerData::intervalLabel($minutes),
        ]);

        return [AutomationApprovalData::new(Icon::Terminal, __('automation.approval.command'), $line)];
    }

    /**
     * The chats outside its own that it reads, writes in or was made from.
     *
     * @param  AutomationDraft  $draft
     * @param  Actor  $viewer
     * @return list<AutomationApprovalData>
     */
    private function outsideChatsOf(AutomationDraft $draft, Actor $viewer): array
    {
        $definition = $draft->definition();
        $chats = [];

        foreach (Option::fromArraysValue($definition->trigger(), 'source') as $id) {
            $chats['automation.approval.listens'] = self::chatOf($id);
        }

        foreach ($this->actions->chatReachedByDraft($definition) as $id) {
            $chats['automation.approval.writes'] = self::chatOf($id);
        }

        foreach ($draft->set_from as $chat) {
            $chats['automation.approval.set_from'] = $chat;
        }

        $labels = $this->homes->visiblePlaces($viewer, array_values($chats));
        $approvals = [];

        foreach ($chats as $words => $chat) {
            if ($chat !== $draft->place) {
                $approvals[] = AutomationApprovalData::new(Icon::Speech, __($words), $labels[$chat] ?? __('automation.restricted'));
            }
        }

        return $approvals;
    }

    /**
     * Work that takes effect outside its chat, such as a task in another project.
     *
     * @param  AutomationDraft  $draft
     * @return list<AutomationApprovalData>
     */
    private function outsideWorkOf(AutomationDraft $draft): array
    {
        $approvals = [];

        foreach ($draft->definition()->actionKey() as $key) {
            foreach ($this->actions->available($key) as $action) {
                $approvals = $this->outsideWorkBy($action, $key, $draft);
            }
        }

        return $approvals;
    }

    /**
     * What the action does outside the chat of the draft; nothing for one that stays in it.
     *
     * @param  Action  $action
     * @param  string  $key
     * @param  AutomationDraft  $draft
     * @return list<AutomationApprovalData>
     */
    private function outsideWorkBy(Action $action, string $key, AutomationDraft $draft): array
    {
        $names = DraftGapFinder::inputNames($this->actions->available($key));
        $input = $draft->definition()->input($names);

        $chosen = ChosenActionData::from([
            'key' => $key,
            'input' => $input,
        ]);

        $data = ActionData::chosenFor($draft->actor_id, $chosen);

        if (! $this->approvalAccess->isOutsideHome($data, $draft->actor_id)) {
            return [];
        }

        $labels = Option::fromArraysValue($this->actions->formsOf([$key]), $key)
            ->map(static fn (ActionForm $form): array => $form->chosenLabels($input))
            ->getOrElse([]);

        $description = $action->describe();
        $approvals = [];

        foreach ($description->outsideLabel as $label) {
            $approvals[] = AutomationApprovalData::new($description->icon, $label, implode(' · ', $labels));
        }

        return $approvals;
    }

    /**
     * The integrations whose changes it makes without a request for each.
     *
     * @param  AutomationDraft  $draft
     * @return list<AutomationApprovalData>
     */
    private function changesOf(AutomationDraft $draft): array
    {
        $services = $draft->definition()->services();

        if (! $services->allowsChanges()) {
            return [];
        }

        $allowed = array_column($services->allowances(), 'reference');
        $standings = $this->services->standingsOf($services, $draft->homeReference());
        $names = array_column(array_intersect_key($standings, array_flip($allowed)), 'name');

        $title = __('automation.approval.changes');

        return [AutomationApprovalData::new(Icon::Connections, $title, implode(' · ', $names))];
    }

    /**
     * The chat as the text of its reference.
     */
    private static function chatOf(string $inboxId): string
    {
        return RecordReference::to(Inbox::class, $inboxId)->toText();
    }
}
