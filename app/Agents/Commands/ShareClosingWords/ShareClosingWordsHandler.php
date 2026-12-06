<?php

declare(strict_types=1);

namespace App\Agents\Commands\ShareClosingWords;

use App\Agents\Dtos\TaggedReply;
use App\Agents\Models\Agent;
use App\Bus\Attributes\AtomicChildren;
use App\Bus\Contracts\CommandHandler;
use App\Messages\Commands\SendMessage\SendMessageCommand;
use App\Messages\Models\Message;
use App\Profiles\Jobs\StopIdleScriptEditor;
use App\Profiles\Models\ScriptEditorBinding;
use App\Resolvers\Agents\AgentResolver;
use App\Resolvers\Inboxes\InboxResolver;
use App\Resolvers\Messages\MessageResolver;
use App\Resolvers\Profiles\ScriptEditorBindingResolver;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\Resolver;
use App\Support\Resolver\Attributes\ResolvesAs;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\Scopes\EntryValue;
use App\Support\Resolver\Scopes\IdScope;
use App\Support\Time\Contracts\ServerClock;
use Generator;
use Illuminate\Contracts\Bus\Dispatcher;

// ----------[ Resolver Scopes ]----------

#[Scoped(Agent::class, [
    new IdScope(new EntryValue('command.stack.agentId')),
])]

// ----------[ Attributes ]----------

#[AtomicChildren('The closing words are sent in the stop hook\'s own unit, so a refused send fails the share with it.')]
final readonly class ShareClosingWordsHandler implements CommandHandler
{
    /**
     * @param  AgentResolver<Agent>  $agent
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[ResolvesAs(ModelResolver::ONE)]
        private AgentResolver $agent,

        // ----------[ Dependencies ]----------

        private ServerClock $clock,
        private Dispatcher $jobs,
        #[Locked]
        private ScriptEditorBindingResolver $scriptEditorBindingResolver,
        #[Resolver]
        private MessageResolver $messageResolver,
        #[Resolver]
        private InboxResolver $inboxResolver,

    ) {}

    /**
     * @return Generator<int, SendMessageCommand>
     */
    public function handle(ShareClosingWordsCommand $command): Generator
    {
        $agent = $this->agent->resolve();

        if (TaggedReply::isWrittenIn($command->closingWords)) {
            $reply = TaggedReply::readFrom($command->closingWords);

            yield from $this->replyWith($reply, $agent);

            return;
        }

        $inbox = $this->inboxResolver->sharedWithParentFor($agent)->resolve();

        if ($inbox->isDefined()) {
            yield new SendMessageCommand($inbox->get()->id, $command->closingWords);
        }
    }

    /**
     * A tagged reply is sent once: a message the agent already replied to through the tool gets no second reply.
     *
     * @return Generator<int, SendMessageCommand>
     */
    private function replyWith(TaggedReply $reply, Agent $agent): Generator
    {
        $binding = $this->scriptEditorBindingResolver->forInbox($reply->inboxId)->optional()->resolve();

        if ($binding->filter(fn (ScriptEditorBinding $held) => ! $this->isBoundTo($held, $agent))->isDefined()) {
            return;
        }

        if ($this->messageResolver->isRepliedBy($reply->inboxId, $reply->messageNumber, $agent)->resolve()) {
            return;
        }

        yield new SendMessageCommand($reply->inboxId, $reply->body, $reply->messageNumber);

        $binding->forAll($this->admitClosingWords(...));
    }

    private function isBoundTo(ScriptEditorBinding $binding, Agent $agent): bool
    {
        return $binding->agent_id === $agent->id && $binding->removed_at === null;
    }

    private function admitClosingWords(ScriptEditorBinding $binding): void
    {
        $binding->admitMessage($this->clock->now());
        $this->jobs->dispatch(new StopIdleScriptEditor($binding->id, $binding->generation)->delay($binding->due_at));
    }
}
