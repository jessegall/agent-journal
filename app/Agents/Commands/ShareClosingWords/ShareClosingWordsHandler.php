<?php

declare(strict_types=1);

namespace App\Agents\Commands\ShareClosingWords;

use App\Agents\Dtos\TaggedReply;
use App\Agents\Models\Agent;
use App\Bus\Attributes\AtomicChildren;
use App\Bus\Contracts\CommandHandler;
use App\Bus\Results\AfterCommit;
use App\Messages\Commands\SendMessage\SendMessageCommand;
use App\Messages\Models\Message;
use App\Profiles\Jobs\StopIdleScriptEditor;
use App\Profiles\Models\ScriptEditorBinding;
use App\Resolvers\Agents\AgentResolver;
use App\Resolvers\Inboxes\InboxResolver;
use App\Resolvers\Messages\MessageResolver;
use App\Resolvers\Profiles\ScriptEditorBindingResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Resolver;
use App\Support\Time\Contracts\ServerClock;
use Generator;

#[AtomicChildren('The closing words are sent in the stop hook\'s own unit, so a refused send fails the share with it.')]
final readonly class ShareClosingWordsHandler implements CommandHandler
{
    /**
     * @param  AgentResolver<Agent>  $agent
     * @param  ScriptEditorBindingResolver<ScriptEditorBinding>  $binding
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind('stack.agentId')]
        private AgentResolver $agent,

        #[Lock]
        private ScriptEditorBindingResolver $binding,

        #[Resolver]
        private MessageResolver $message,

        #[Resolver]
        private InboxResolver $inbox,

        // ----------[ Dependencies ]----------

        private ServerClock $clock,

    ) {}

    /**
     * @return Generator<int, SendMessageCommand|AfterCommit>
     */
    public function handle(ShareClosingWordsCommand $command): Generator
    {
        $agent = $this->agent->resolve();

        if (TaggedReply::isWrittenIn($command->closingWords)) {
            $reply = TaggedReply::readFrom($command->closingWords);

            yield from $this->replyWith($reply, $agent);

            return;
        }

        $inbox = $this->inbox->sharedWithParentFor($agent)->resolve();

        if ($inbox->isDefined()) {
            yield new SendMessageCommand($inbox->get()->id, $command->closingWords);
        }
    }

    /**
     * A tagged reply is sent once: a message the agent already replied to through the tool gets no second reply.
     *
     * @return Generator<int, SendMessageCommand|AfterCommit>
     */
    private function replyWith(TaggedReply $reply, Agent $agent): Generator
    {
        $binding = $this->binding->forInbox($reply->inboxId)->optional()->resolve();

        if ($binding->filterNot(fn (ScriptEditorBinding $held) => $this->isBoundTo($held, $agent))->isDefined()) {
            return;
        }

        if ($this->message->isRepliedBy($reply->inboxId, $reply->messageNumber, $agent)->resolve()) {
            return;
        }

        yield new SendMessageCommand($reply->inboxId, $reply->body, $reply->messageNumber);

        if ($binding->isDefined()) {
            yield $this->admitClosingWords($binding->get());
        }
    }

    private function isBoundTo(ScriptEditorBinding $binding, Agent $agent): bool
    {
        return $binding->agent_id === $agent->id && $binding->removed_at === null;
    }

    private function admitClosingWords(ScriptEditorBinding $binding): AfterCommit
    {
        $binding->admitMessage($this->clock->now());

        return AfterCommit::job(new StopIdleScriptEditor($binding->id, $binding->generation)->delay($binding->due_at));
    }
}
