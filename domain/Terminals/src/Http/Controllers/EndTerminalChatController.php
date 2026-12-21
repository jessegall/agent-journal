<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Controllers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Terminals\Models\TerminalChat;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Ends the run of a terminal chat when its driver closes: the run the token was made for and no other, also when it
 * already ended.
 */
final readonly class EndTerminalChatController
{
    /**
     * How much of the reason a subagent stopped is passed on.
     */
    private const int FAILURE_LENGTH = 1000;

    public function __construct(
        private CommandBus $commands,
        private CurrentActor $current,
        private InboxesApi $inboxes,
    ) {}

    /**
     * No content once the run has ended; an unknown token is refused.
     */
    public function __invoke(Request $request): Response
    {
        $token = (string) $request->bearerToken();

        foreach (DriverRun::query()->issuedToken($token)->option() as $run) {
            $this->tellParent($run, $request->string('failure')->limit(self::FAILURE_LENGTH)->toString());
            $this->endIfOpen($run);

            return new Response(status: Response::HTTP_NO_CONTENT);
        }

        return new Response(status: Response::HTTP_UNAUTHORIZED);
    }

    /**
     * Writes to the parent of a subagent why it could not go on; nothing for one that ended well, or a chat of a user.
     */
    private function tellParent(DriverRun $run, string $failure): void
    {
        $chats = TerminalChat::query()->forRun($run->id)->option()
            ->filter(static fn (TerminalChat $chat): bool => ! $run->is_ended && $chat->parent_actor_id->isDefined());

        foreach ($failure === '' ? [] : $chats as $chat) {
            $this->current->actingAs($chat->agent_actor_id, fn (): mixed => $this->inboxes->send(
                $chat->inbox_id,
                __('terminals.subagent.stopped', ['reason' => $failure]),
            ));
        }
    }

    /**
     * Ends the run unless it ended already.
     */
    private function endIfOpen(DriverRun $run): void
    {
        if ($run->is_ended) {
            return;
        }

        $this->commands->dispatch(new EndDriverRunCommand($run->id));
    }
}
