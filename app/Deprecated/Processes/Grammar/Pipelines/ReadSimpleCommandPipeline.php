<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Grammar\Pipelines;

use App\Deprecated\Bus\Contracts\CommandReader;
use App\Deprecated\Bus\Contracts\PipelineDefinition;
use App\Deprecated\Bus\Pipelines\Support\Step;
use App\Deprecated\Processes\Grammar\NodeRead;
use App\Deprecated\Processes\Grammar\Pipes\AttachRedirectToSimpleCommand;
use App\Deprecated\Processes\Grammar\Pipes\AttachWordToSimpleCommand;
use App\Deprecated\Processes\Grammar\Pipes\CloseSimpleCommandNode;
use App\Deprecated\Processes\Grammar\Pipes\OpenSimpleCommandNode;
use App\Deprecated\Processes\Grammar\SimpleCommandDraft;
use App\Deprecated\Processes\Grammar\Unparsed\UnparsedCommand;
use App\Deprecated\Support\Syntax\TokenCursor;

/**
 * simple := (assignment | word | redirect)+; each word runs through the word pipeline and each redirect through the
 * redirect pipeline. A line of only redirects is still a command, with no program. Any command no other reader takes
 * is a simple command.
 *
 * @implements PipelineDefinition<UnparsedCommand, NodeRead>
 *
 * @deprecated
 */
final readonly class ReadSimpleCommandPipeline implements CommandReader, PipelineDefinition
{
    public string $input = UnparsedCommand::class;

    public string $output = NodeRead::class;

    public static function reads(TokenCursor $cursor): bool
    {
        return true;
    }

    public function pipes(): array
    {
        $steps = Step::conditional(
            fn (SimpleCommandDraft $command) => $command->isAtRedirect(),
            then: AttachRedirectToSimpleCommand::class,
            else: AttachWordToSimpleCommand::class
        );

        return [
            OpenSimpleCommandNode::class,
            Step::repeated(
                $steps,
                while: fn (SimpleCommandDraft $command) => $command->continues()
            ),
            CloseSimpleCommandNode::class,
        ];
    }
}
