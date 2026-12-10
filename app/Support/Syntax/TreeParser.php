<?php

declare(strict_types=1);

namespace App\Support\Syntax;

use App\Access\Dtos\ShellNode;
use App\Bus\Contracts\PipelineRunner;
use App\Processes\Dtos\ShellTree;
use App\Processes\Enums\ShellDialect;
use App\Processes\Exceptions\ShellGrammarStopped;
use App\Processes\Grammar\Dtos\SourceRange;
use App\Processes\Grammar\Dtos\TreeDiagnostic;
use App\Processes\Grammar\Pipelines\BuildShellTreePipeline;
use App\Shell\Enums\NodeType;
use App\Support\Lines\ShellLine;

/**
 * Core's shell syntax: runs the line through the shell analysis pipeline. Invalid syntax or a limit keeps only a
 * diagnostic, never a partial tree. Every call opens its own draft, so it holds no request data.
 *
 * @deprecated
 */
final readonly class TreeParser
{
    public function __construct(private PipelineRunner $pipelines) {}

    public function parse(string $line, ShellDialect $dialect): ShellTree
    {
        try {
            return $this->pipelines->run(
                BuildShellTreePipeline::class,
                new ShellLine($line, $dialect),
                ShellTree::class,
            );
        } catch (ShellGrammarStopped $stopped) {
            $root = new ShellNode(0, NodeType::Sequence, new SourceRange(0, strlen($line)), true, 0);

            $diagnostic = TreeDiagnostic::at($stopped->position, $stopped->reason);

            return new ShellTree(
                $line,
                $dialect,
                $stopped->outcome,
                [0 => $root],
                0,
                $diagnostic,
            );
        }
    }
}
