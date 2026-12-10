<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Dtos;

use App\Deprecated\Access\Dtos\ShellNode;
use App\Deprecated\Processes\Exceptions\StartProcessRefused;
use App\Deprecated\Shell\Enums\NodeType;
use Spatie\LaravelData\Dto;
use App\Deprecated\Processes\Dtos\ShellTree;

/**
 * The line a started process runs: the command as given, or only the first command of a pipeline, since the journal
 * reads the process's output itself.
 *
 * @deprecated
 */
final class WatchedLine extends Dto
{
    /**
     * The commands at the top of a line that make it more than one command, or one that does not wait.
     */
    private const array LISTS = [
        NodeType::AndList,
        NodeType::OrList,
        NodeType::Sequence,
        NodeType::Background,
    ];

    public function __construct(
        public readonly string $line,
        public readonly bool $hasDroppedPipe,
    ) {}

    /**
     * @throws StartProcessRefused when the line holds more than one command
     */
    public static function of(ShellTree $tree): self
    {
        $command = self::singleCommand($tree);

        if ($command->type !== NodeType::Pipeline) {
            return new self($tree->source, false);
        }

        $first = $tree->children($command->id)[0];
        $text = $tree->textOf($first->range);

        return new self($text, true);
    }

    private static function isCommand(ShellNode $node): bool
    {
        return $node->type !== NodeType::Comment;
    }

    private static function singleCommand(ShellTree $tree): ShellNode
    {
        $children = $tree->children($tree->root);
        $commandNodes = array_filter($children, self::isCommand(...));
        $commands = array_values($commandNodes);

        if (self::hasMultipleCommands($commands)) {
            throw StartProcessRefused::notOneCommand();
        }

        return $commands[0];
    }

    /** @param  array<array-key, mixed>  $commands */
    private static function hasMultipleCommands(array $commands): bool
    {
        return count($commands) !== 1 || in_array($commands[0]->type, self::LISTS, true);
    }
}
