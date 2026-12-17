<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Data;

use App\Engine\Presence\Commands\MarkActorOffline\MarkActorOfflineCommand;
use App\Engine\Presence\PresenceReader;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\PageActionData;
use App\Http\Data\RecordActionsData;
use Domain\Core\Agents\Commands\DeleteAgent\DeleteAgentCommand;
use Domain\Core\Agents\Http\AgentAccountForm;
use Domain\Core\Agents\Http\AgentFormFactory;
use Domain\Core\Agents\Models\Agent;
use Illuminate\Container\Container;

/**
 * An agent's actions in its list item's menu and on its reader, built from the model.
 */
final class AgentActionsData extends RecordActionsData
{
    /**
     * Opening the agent, renaming it, putting it on another driver, taking it offline while it is online, then deleting
     * it; the chat it opens is added by the domain that holds chats.
     */
    public static function fromAgent(Agent $agent): self
    {
        $rename = AgentFormFactory::rename($agent->asResource());
        $open = PageActionData::visit(__('agents.actions.open'), route('agents.show', $agent->id));

        if ($agent->isNative()) {
            return self::of([$open]);
        }

        $actions = self::of([$open])
            ->withForm(AgentFormFactory::RENAME, $rename)
            ->withForm(__('agents.account_form.label'), AgentAccountForm::of($agent));

        return self::withGoOffline($agent, $actions)
            ->withDelete(DeleteAgentCommand::class, $agent->id, __('agents.actions.delete_question'), __('agents.actions.deleted'));
    }

    /**
     * The actions with Go offline, which needs a confirmation and stops what the agent runs, while the agent is online.
     */
    private static function withGoOffline(Agent $agent, self $actions): self
    {
        $isOnline = Container::getInstance()->make(PresenceReader::class)->isOnline($agent->actor_id);

        if (! $isOnline) {
            return $actions;
        }

        $address = ReaderActionAddress::withoutRecord(MarkActorOfflineCommand::class, [
            'actor' => $agent->actor_id,
            'notice' => __('agents.actions.gone_offline'),
        ]);

        $confirm = __('agents.actions.go_offline_question', ['name' => $agent->name]);
        $goOffline = PageActionData::post(__('agents.actions.go_offline'), $address)->withConfirm($confirm);

        return $actions->withAction($goOffline);
    }
}
