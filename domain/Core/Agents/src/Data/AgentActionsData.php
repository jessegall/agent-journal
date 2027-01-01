<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Data;

use App\Engine\Presence\Commands\MarkActorOffline\MarkActorOfflineCommand;
use App\Engine\Presence\Contracts\PresenceReader;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\CreationFormData;
use App\Http\Data\PageActionData;
use App\Http\Data\RecordActionsData;
use Closure;
use Domain\Core\Agents\Commands\DeleteAgent\DeleteAgentCommand;
use Domain\Core\Agents\Commands\UpdateAgent\UpdateAgentCommand;
use Domain\Core\Agents\Http\AgentAccountForm;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Resources\AgentResource;
use Illuminate\Container\Container;

/**
 * An agent's actions in its list item's menu and on its reader, built from the model.
 */
final class AgentActionsData extends RecordActionsData
{
    /**
     * Opening the agent, renaming it, putting it on another driver, switching its new tasks, taking it offline while it is online, then deleting
     * it; the page it opens is added by the domain that holds it.
     */
    public static function fromAgent(Agent $agent): self
    {
        $rename = self::rename($agent->asResource());
        $open = PageActionData::visit(__('agents.actions.open'), route('agents.show', $agent->id));

        if ($agent->isNative()) {
            return self::of([$open]);
        }

        $actions = self::of([$open])->withForm(__('core.frontend.words.rename'), $rename);

        foreach (AgentAccountForm::of($agent) as $accountForm) {
            $actions = $actions->withForm(__('agents.account_form.label'), $accountForm);
        }

        $actions = $actions->withAction(self::tasksSwitchOf($agent));

        return self::withGoOffline($agent, $actions)->withDeleteAction(self::deleteOf($agent));
    }

    /**
     * The item that stops the agent taking new tasks, or lets it take them again.
     */
    private static function tasksSwitchOf(Agent $agent): PageActionData
    {
        $textKey = $agent->takes_new_tasks ? 'agents.actions.take_no_tasks' : 'agents.actions.take_tasks';

        return PageActionData::ofCommand(__($textKey), UpdateAgentCommand::class, $agent->id, [
            'takesNewTasks' => (int) ! $agent->takes_new_tasks,
        ]);
    }

    /**
     * The delete of the agent: one confirmation while it is idle, and while a run keeps it busy a Force that says why
     * and ends that run.
     */
    private static function deleteOf(Agent $agent): PageActionData
    {
        $delete = PageActionData::deleteThrough(
            DeleteAgentCommand::class,
            $agent->id,
            __('agents.actions.delete_question', ['name' => $agent->name]),
            __('agents.actions.deleted'),
        );

        return $agent->busyNotice()->map(self::forceDeleteOf($agent))->getOrElse($delete);
    }

    /**
     * The Force that deletes the busy agent anyway, asking first with the reason it is busy.
     *
     * @param  Agent  $agent
     * @return Closure(string): PageActionData
     */
    private static function forceDeleteOf(Agent $agent): Closure
    {
        $address = ReaderActionAddress::of(DeleteAgentCommand::class, $agent->id, [
            'notice' => __('agents.actions.deleted'),
            'isForced' => 1,
        ]);

        return static fn (string $reason): PageActionData => PageActionData::post(
            __('agents.actions.force_delete'),
            $address,
        )
            ->withConfirm(__('agents.actions.delete_busy_question', [
                'name' => $agent->name,
                'reason' => $reason,
            ]))
            ->asDangerous()
            ->removing($agent->id);
    }

    /**
     * The actions with Go offline, which needs a confirmation and stops what the agent runs, while the agent is online in
     * its container; an agent on the user's machine goes offline when its terminal closes.
     */
    private static function withGoOffline(Agent $agent, self $actions): self
    {
        $isOnline = Container::getInstance()->make(PresenceReader::class)->isOnline($agent->actor_id);
        $canGoOffline = $isOnline && $agent->worksInAgentContainer();

        if (! $canGoOffline) {
            return $actions;
        }

        $address = ReaderActionAddress::withoutRecord(MarkActorOfflineCommand::class, [
            'actor' => $agent->actor_id,
            'notice' => __('agents.actions.gone_offline'),
        ]);

        $confirm = __('agents.actions.go_offline_question', ['name' => $agent->name]);

        $goOffline = PageActionData::post(__('agents.actions.go_offline'), $address)
            ->withConfirm($confirm)
            ->asDangerous();

        return $actions->withAction($goOffline);
    }

    /**
     * The form that gives the agent another name, filled with its name.
     */
    private static function rename(AgentResource $agent): CreationFormData
    {
        return CreationFormData::renameThrough($agent->name, 'name', UpdateAgentCommand::class, $agent->id);
    }
}
