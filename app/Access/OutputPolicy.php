<?php

declare(strict_types=1);

namespace App\Access;

use App\Access\Dtos\HiddenOutput;
use App\Access\Dtos\OutputVerdict;
use App\Access\Dtos\ShellNode;
use App\Http\Dtos\Redirect;
use App\Processes\Dtos\ShellTree;
use App\Shell\Dtos\Classification;
use App\Shell\Dtos\SegmentClassification;
use App\Shell\Enums\NodeType;
use App\Shell\Enums\OutputRequirement;
use App\Shell\Enums\RedirectType;
use App\Shell\Enums\StreamUse;

/**
 * Refuses a command line that would hide the output of a check or build before anything starts: a pipe out of the segment or anything around it, a redirect of its output or errors to a file or
 * /dev/null, a closed stream, or a merge of its streams when its contract needs them apart. pipefail and ! skip
 * nothing; an input redirect and an ordinary segment are never refused.
 */
final readonly class OutputPolicy
{
    public function check(Classification $classification): OutputVerdict
    {
        $hidden = [];

        foreach ($classification->segments as $segment) {
            if ($segment->purpose->outputRequirement() === OutputRequirement::Full) {
                $hidden = [
                    ...$hidden,
                    ...$this->hiddenAround($classification->tree, $segment),
                ];
            }
        }

        return new OutputVerdict($hidden);
    }

    /**
     * @return list<HiddenOutput>
     */
    private function hiddenAround(ShellTree $tree, SegmentClassification $segment): array
    {
        $segmentNode = $segment->nodeIn($tree);
        $correction = $tree->withoutRedirects($segmentNode);
        $hidden = [];
        $node = $segmentNode;

        while (true) {
            foreach ($node->redirects as $redirect) {
                $lost = $this->lostBy($redirect, $segment);

                if ($this->losesOutput($lost)) {
                    $streams = implode(' and ', $lost);
                    $redirectText = $tree->textOf($redirect->range);
                    $hidden[] = new HiddenOutput($segment->node, $streams, $redirectText, $correction);
                }
            }

            if ($this->isRootNode($node)) {
                return $hidden;
            }

            $parent = $tree->node($node->parent);

            if ($this->isUpstreamPipelineCommand($parent, $tree, $node)) {
                $hidden[] = new HiddenOutput($segment->node, 'output and exit status', 'the pipe', $correction);
            }

            $node = $parent;
        }
    }

    /**
     * @return list<string>
     */
    private function lostBy(Redirect $redirect, SegmentClassification $segment): array
    {
        if (! $this->isOutputDescriptor($redirect)) {
            return [];
        }

        $stream = $redirect->descriptor === 1 ? 'standard output' : 'standard error';

        if ($redirect->type->hidesOutput()) {
            return [$stream];
        }

        $merged = $redirect->type === RedirectType::DuplicateOutput;

        $requiresSeparateStreams = array_any(
            $segment->contracts,
            fn ($contract) => $contract->output->streams === StreamUse::Separate,
        );

        $mergesRequiredStreams = $merged && $requiresSeparateStreams;

        if ($mergesRequiredStreams) {
            return ["{$stream} kept apart"];
        }

        return [];
    }

    private function isBeforeTheLastCommand(ShellTree $tree, ShellNode $pipeline, ShellNode $command): bool
    {
        $pipelineChildren = $tree->children($pipeline->id);

        $children = collect($pipelineChildren)->reject(fn (ShellNode $child) => in_array($child->type, [
            NodeType::Comment,
            NodeType::Redirect,
        ], true))->all();

        $commands = array_values($children);

        return $commands !== [] && $commands[array_key_last($commands)]->id !== $command->id;
    }

    private function isOutputDescriptor(\App\Http\Dtos\Redirect $redirect): bool
    {
        return in_array($redirect->descriptor, [1, 2], true);
    }

    /**
     * @param  array<array-key, mixed>  $lost
     * @phpstan-assert-if-true !array{} $lost
     */
    private function losesOutput(array $lost): bool
    {
        return $lost !== [];
    }

    private function isRootNode(\App\Access\Dtos\ShellNode $node): bool
    {
        return (bool) ($node->isRoot);
    }

    private function isUpstreamPipelineCommand(
        \App\Access\Dtos\ShellNode $parent,
        \App\Processes\Dtos\ShellTree $tree,
        \App\Access\Dtos\ShellNode $node,
    ): bool
    {
        return $parent->type === NodeType::Pipeline && $this->isBeforeTheLastCommand($tree, $parent, $node);
    }
}
