<?php

declare(strict_types=1);

namespace App\Access;

use App\Access\Data\ShellNode;
use App\Access\Dtos\HiddenOutput;
use App\Access\Dtos\OutputVerdict;
use App\Http\Data\Redirect;
use App\Processes\Data\ShellTree;
use App\Shell\Dtos\Classification;
use App\Shell\Dtos\PartClassification;
use App\Shell\Enums\NodeType;
use App\Shell\Enums\OutputRequirement;
use App\Shell\Enums\RedirectType;
use App\Shell\Enums\StreamUse;

/**
 * Refuses a command line that would hide the output of a check or build before anything starts: a pipe out of the part or anything around it, a redirect of its output or errors to a file or
 * /dev/null, a closed stream, or a merge of its streams when its contract needs them apart. pipefail and ! skip
 * nothing; an input redirect and an ordinary part are never refused.
 */
final readonly class OutputPolicy
{
    public function check(Classification $classification): OutputVerdict
    {
        $hidden = [];

        foreach ($classification->parts as $part) {
            if ($part->purpose->outputRequirement() === OutputRequirement::Full) {
                $hidden = [
                    ...$hidden,
                    ...$this->hiddenAround($classification->tree, $part),
                ];
            }
        }

        return new OutputVerdict($hidden);
    }

    /**
     * @return list<HiddenOutput>
     */
    private function hiddenAround(ShellTree $tree, PartClassification $part): array
    {
        $partNode = $part->nodeIn($tree);
        $correction = $tree->withoutRedirects($partNode);
        $hidden = [];
        $node = $partNode;

        while (true) {
            foreach ($node->redirects as $redirect) {
                $lost = $this->lostBy($redirect, $part);

                if ($lost !== []) {
                    $streams = implode(' and ', $lost);
                    $redirectText = $tree->textOf($redirect->range);
                    $hidden[] = new HiddenOutput($part->node, $streams, $redirectText, $correction);
                }
            }

            if ($node->isRoot) {
                return $hidden;
            }

            $parent = $tree->node($node->parent);

            if ($parent->type === NodeType::Pipeline && $this->isBeforeTheLastCommand($tree, $parent, $node)) {
                $hidden[] = new HiddenOutput($part->node, 'output and exit status', 'the pipe', $correction);
            }

            $node = $parent;
        }
    }

    /**
     * @return list<string>
     */
    private function lostBy(Redirect $redirect, PartClassification $part): array
    {
        if (! in_array($redirect->descriptor, [1, 2], true)) {
            return [];
        }

        $stream = $redirect->descriptor === 1 ? 'standard output' : 'standard error';

        if ($redirect->type->hidesOutput()) {
            return [$stream];
        }

        $merged = $redirect->type === RedirectType::DuplicateOutput;

        $requiresSeparateStreams = array_any(
            $part->contracts,
            fn ($contract) => $contract->output->streams === StreamUse::Separate,
        );

        if ($merged && $requiresSeparateStreams) {
            return ["{$stream} kept apart"];
        }

        return [];
    }

    private function isBeforeTheLastCommand(ShellTree $tree, ShellNode $pipeline, ShellNode $command): bool
    {
        $pipelineChildren = $tree->children($pipeline->id);

        $children = array_filter(
            $pipelineChildren,
            fn (ShellNode $child) => ! in_array($child->type, [NodeType::Comment, NodeType::Redirect], true),
        );

        $commands = array_values($children);

        return $commands !== [] && $commands[array_key_last($commands)]->id !== $command->id;
    }
}
