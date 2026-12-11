<?php

declare(strict_types=1);

namespace Domain\Comments\Mcp\Tools;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Mcp\CommandTool;
use Domain\Comments\Commands\CreateComment\CreateCommentCommand;
use Domain\Comments\Data\CreateCommentData;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use PhpOption\None;

#[Description('Creates a comment with the next comment number.')]
final class CreateCommentTool extends CommandTool
{
    protected string $name = 'comments_create';

    /**
     * The arguments of the tool.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'text' => $schema->string()->description('The remark, in plain words.')->required(),
            'record' => $schema->string()->description('The record it is written on, as type:id.')->required(),
        ];
    }

    /**
     * Makes the command that creates the comment.
     */
    protected function commandFor(Request $request, Actor $actor): Command
    {
        $text = $request->string('text')->toString();
        $record = $request->string('record')->toString();
        $data = CreateCommentData::validateAndCreate(['text' => $text, 'record' => $record]);

        return new CreateCommentCommand($actor->getKey(), $data, None::create());
    }
}
