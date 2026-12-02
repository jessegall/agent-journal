<?php

declare(strict_types=1);

namespace App\Access;

use App\Access\Data\HiddenOutput;
use App\Access\Data\OutputVerdict;
use App\Access\Data\ShellNode;
use App\CommandRules\Data\Classification;
use App\CommandRules\Data\PartClassification;
use App\CommandRules\Enums\NodeType;
use App\CommandRules\Enums\OutputRequirement;
use App\CommandRules\Enums\RedirectType;
use App\CommandRules\Enums\StreamUse;
use App\Http\Data\Redirect;
use App\Processes\Data\ShellTree;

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
        $own = $part->nodeIn($tree);
        $correction = $tree->withoutRedirects($own);
        $hidden = [];
        $node = $own;

        while (true) {
            foreach ($node->redirects as $redirect) {
                $lost = $this->lostBy($redirect, $part);

                if ($lost !== []) {
                    $hidden[] = new HiddenOutput(
                        $part->node,
                        implode(' and ', $lost),
                        $tree->textOf($redirect->range),
                        $correction,
                    );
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
        $commands = array_values(
            array_filter(
                $tree->children($pipeline->id),
                fn (ShellNode $child) => ! in_array($child->type, [NodeType::Comment, NodeType::Redirect], true),
            ),
        );

        return $commands !== [] && $commands[array_key_last($commands)]->id !== $command->id;
    }
}
