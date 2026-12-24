<?php

declare(strict_types=1);

namespace Domain\Comments\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\Some;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use Domain\Comments\Commands\CreateComment\CreateCommentCommand;
use Domain\Comments\Data\CreateCommentData;
use Domain\Comments\Models\Comment;
use Domain\Comments\Models\CommentReceipt;
use Domain\Comments\Resources\CommentResource;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Illuminate\Database\Eloquent\Collection;

/**
 * Tasks of an agent or of a user, with comments on them.
 */
trait CommentsOnTask
{
    use SeedsAccounts;

    /**
     * A task that belongs to the actor, as its reference.
     */
    private function taskOf(Actor $owner): string
    {
        $data = CreateTaskData::new(title: 'Write the guide');
        $task = $this->asActor($owner, fn (): mixed => $this->dispatch(new CreateTaskCommand($data)));

        return "task:{$task->id}";
    }

    /**
     * The answer to the agent's driver asking to use the shell.
     */
    private function toolRequestOf(Actor $agent): HookResponse
    {
        $call = new HookCall('PreToolUse', [], ToolType::Shell, toolName: new Some('Bash'));

        return $this->asActor(
            $agent,
            fn (): HookResponse => $this->dispatch(new ListenHookCommand($agent->actorId(), $call)),
        );
    }

    /**
     * The ids of the actors that were told of the comment.
     *
     * @param  CommentResource  $comment
     * @return list<string>
     */
    private function toldOf(CommentResource $comment): array
    {
        return $this->receiptsOf($comment)->map(static fn (CommentReceipt $one): string => $one->actor_id)->all();
    }

    /**
     * What came of the comment at each agent.
     *
     * @param  CommentResource  $comment
     * @return Collection<int, CommentReceipt>
     */
    private function receiptsOf(CommentResource $comment): Collection
    {
        return Comment::query()->findOrFail($comment->id)->allReceipts();
    }

    /**
     * What the actor writes on the record.
     */
    private function commentOf(Actor $writer, string $record, string $text = 'Leave out the old part.'): CommentResource
    {
        $command = new CreateCommentCommand(CreateCommentData::new($text, $record));

        return $this->asActor($writer, fn (): CommentResource => $this->dispatch($command));
    }

    /**
     * What the actor writes on a message of the chat.
     */
    private function commentOnMessage(Actor $writer, string $chatId, string $messageId): CommentResource
    {
        $data = CreateCommentData::new('Leave out the old part.', "inbox:{$chatId}")->onMessage($messageId);

        return $this->asActor($writer, fn (): CommentResource => $this->dispatch(new CreateCommentCommand($data)));
    }
}
