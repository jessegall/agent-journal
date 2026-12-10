<?php

declare(strict_types=1);

namespace Domain\Comments\Mcp\Tools;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Mcp\CommandTool;
use Domain\Comments\Commands\UpdateComment\UpdateCommentCommand;
use Domain\Comments\Data\UpdateCommentData;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Changes a comment; what is left out stays.')]
final class UpdateCommentTool extends CommandTool
{
    protected string $name = 'comments_update';

    /**
     * The arguments of the tool.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'comment' => $schema->string()->description('The id of the comment.')->required(),
            'text' => $schema->string()->description('The remark, in plain words.'),
            'record' => $schema->string()->description('The record it is written on, as type:id.'),
        ];
    }

    /**
     * Makes the command that updates the comment.
     */
    protected function commandFor(Request $request, Actor $actor): Command
    {
        $changes = $request->only(['text', 'record']);
        $data = UpdateCommentData::validateAndCreate($changes);

        return new UpdateCommentCommand($actor->getKey(), $request->string('comment')->toString(), $data);
    }
}
