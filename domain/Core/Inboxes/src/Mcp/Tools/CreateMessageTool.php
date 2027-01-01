<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Actors\Contracts\UserReader;
use App\Engine\Bus\Command;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\RunDeliveries;
use App\Mcp\Attributes\AlwaysAvailable;
use App\Mcp\Attributes\AlwaysLoaded;
use App\Mcp\Attributes\SafeWithOutsiders;
use App\Mcp\Attributes\UseWords;
use App\Mcp\CommandTool;
use Domain\Core\Inboxes\Attributes\WritesMessage;
use Domain\Core\Inboxes\Commands\CreateMessage\CreateMessageCommand;
use Domain\Core\Inboxes\Contracts\ImportantTag;
use Domain\Core\Inboxes\Contracts\TurnMessagesReader;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\Enums\MessageGuarding;
use Domain\Core\Inboxes\Exceptions\InboxRefused;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Models\InboxMember;
use Domain\Core\Inboxes\Resources\MessageResource;
use Domain\Core\Inboxes\SharedInboxResolver;
use Domain\Core\Inboxes\Support\AnsweredMessageReader;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[AlwaysLoaded]
#[WritesMessage]
#[AlwaysAvailable]
#[Name('messages_create')]
#[Policy(Inbox::class, Authorize::Use)]
#[SafeWithOutsiders(chatField: new Some('to'))]
#[UseWords('inboxes.mcp.tools.create_message.done')]
#[Description('inboxes.mcp.tools.create_message.description')]
final class CreateMessageTool extends CommandTool
{
    protected string $command = CreateMessageCommand::class;

    public function __construct(
        private readonly AnsweredMessageReader $answered,
        private readonly CurrentActor $current,
        private readonly SharedInboxResolver $recipients,
        private readonly RunDeliveries $deliveries,
        private readonly ImportantTag $important,
        private readonly UserReader $users,
        private readonly TurnMessagesReader $turnMessages,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'to' => $schema->string()
                ->description(__('inboxes.mcp.tools.create_message.to.description'))
                ->required(),
            'body' => $schema->string()
                ->description(__('inboxes.mcp.tools.create_message.body.description'))
                ->required(),
            'repliesToMessage' => $schema->string()->description(
                __('inboxes.mcp.tools.create_message.replies_to_message.description'),
            ),
            'requestsAnswer' => $schema->boolean()->description(
                __('inboxes.mcp.tools.create_message.requests_answer.description'),
            ),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function commandFor(Request $request): Command
    {
        $data = CreateMessageData::from($request);

        if ($this->important->isAlone($data->body)) {
            throw InboxRefused::markWithoutWords();
        }

        $to = $request->string('to')->toString();
        $inboxId = $this->recipients->inboxIdOf($to, isAnswered: true, body: new Some($data->body));

        $arguments = [
            ...$request->all(),
            'inbox' => $inboxId,
        ];

        if (! $request->filled('repliesToMessage')) {
            $actor = $this->current->actor()->actorId();

            foreach ($this->answered->answeredBy($inboxId, $actor) as $messageId) {
                $arguments['repliesToMessage'] = $messageId;
            }
        }

        unset($arguments['deliveryRequest'], $arguments['deliveryCall'], $arguments['isFromPage'], $arguments['seens']);

        $writerId = $this->current->actor()->actorId();

        $arguments['turns'] = $this->turnMessages->takenBy($inboxId, $writerId)->getOrElse([]);

        $arguments['guarding'] = MessageGuarding::Answered;

        $deliveryRequests = $this->deliveries->requestOf($this->name(), $request->meta() ?? []);

        foreach ($deliveryRequests as $requestId) {
            $arguments['deliveryRequest'] = $requestId;
        }

        // The hook of the call may still wait to be recorded, so there is no request to write on yet.
        if ($deliveryRequests->isEmpty()) {
            foreach ($this->deliveries->callOf($request->meta() ?? []) as $callId) {
                $arguments['deliveryCall'] = $callId;
            }
        }

        return parent::commandFor(new Request($arguments));
    }

    /**
     * Says that an idle agent is not woken by an answer that asks for none, when no user reads it.
     */
    #[Override]
    protected function noteOf(mixed $output): Option
    {
        if (! $output instanceof MessageResource || ! self::isAnswerAskingNone($output)) {
            return new None();
        }

        if ($this->isReadByUser($output)) {
            return new None();
        }

        return new Some(__('inboxes.mcp.tools.create_message.idle_reader'));
    }

    /**
     * Whether the message answers another one and asks for no answer itself.
     */
    private static function isAnswerAskingNone(MessageResource $message): bool
    {
        return $message->repliesToMessageId->isDefined() && ! $message->requestsAnswer;
    }

    /**
     * Whether a user is among those the message is for.
     */
    private function isReadByUser(MessageResource $message): bool
    {
        $memberIds = InboxMember::queryUnder(Inbox::query())->inInbox($message->inboxId)->pluck('actor_id')->all();
        $readerIds = array_diff($memberIds, [$message->actorId]);

        return array_intersect($readerIds, $this->users->ids()) !== [];
    }
}
