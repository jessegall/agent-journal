<?php

declare(strict_types=1);

namespace App\Processes\Dtos;

use App\Access\Data\ShellNode;
use App\Processes\Data\ShellTree;
use App\Processes\Exceptions\StartProcessRefused;
use App\Shell\Enums\NodeType;
use Spatie\LaravelData\Dto;

/**
 * The line a started process runs: the command as given, or only the first command of a pipeline, since the journal
 * reads the process's output itself.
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
        $children = $tree->children($tree->root);
        $commandNodes = array_filter($children, self::isCommand(...));
        $commands = array_values($commandNodes);

        if (count($commands) !== 1 || in_array($commands[0]->type, self::LISTS, true)) {
            throw StartProcessRefused::notOneCommand();
        }

        if ($commands[0]->type !== NodeType::Pipeline) {
            return new self($tree->source, false);
        }

        $first = $tree->children($commands[0]->id)[0];

        return new self($tree->textOf($first->range), true);
    }

    private static function isCommand(ShellNode $node): bool
    {
        return $node->type !== NodeType::Comment;
    }
}
