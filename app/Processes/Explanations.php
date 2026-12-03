<?php

declare(strict_types=1);

namespace App\Processes;

use App\Access\Data\ClassFact;
use App\Access\Data\ShellNode;
use App\Actors\Contracts\AgentTexts;
use App\Bus\Contracts\CommandClassifier;
use App\Http\Data\Redirect;
use App\Processes\Data\ExecutionContext;
use App\Processes\Data\ExplainedNodeData;
use App\Processes\Data\ExplanationData;
use App\Processes\Data\HeldPartData;
use App\Processes\Data\HereDocument;
use App\Processes\Data\ShellTree;
use App\Processes\Declarations\VerificationContract;
use App\Processes\Enums\ShellDialect;
use App\Processes\Grammar\Data\SourceRange;
use App\Shell\ActiveRules;
use App\Shell\Data\Classification;
use App\Shell\Data\PartClassification;
use App\Shell\Data\UnresolvedFact;
use App\Shell\Enums\CommandClass;
use App\Shell\Enums\NodeType;
use App\Shell\Enums\RequestPauseReason;
use App\Support\Syntax\TreeParser;

/**
 * Builds the explanation of a shell line from its syntax tree, the one builder later phases add classes and proposal
 * hints to. It parses only: nothing is started or opened, here-document bodies are left out and no variable is
 * expanded, so no environment value can show.
 */
final readonly class Explanations
{
    private const int EXCERPT_BYTES = 200;

    public function __construct(
        private TreeParser $syntax,
        private CommandClassifier $classifier,
        private ActiveRules $rules,
        private AgentTexts $texts,
    ) {}

    public function explain(string $line, ShellDialect $dialect): ExplanationData
    {
        $tree = $this->syntax->parse($line, $dialect);
        $context = new ExecutionContext($dialect, base_path(), base_path());
        $classification = $this->classifier->classify($tree, $context);

        $treeNodes = array_values($tree->nodes);
        $nodes = array_map(fn (ShellNode $node) => $this->nodeOf($tree, $node, $classification), $treeNodes);

        $classes = $classification->requiredClasses()->classes;

        return ExplanationData::from([
            'outcome' => $tree->outcome->value,
            'diagnostic' => $tree->diagnostic === null ? null : $this->texts->render($tree->diagnostic->reason),
            'diagnosticPosition' => $tree->diagnostic?->position,
            'executableParts' => count($tree->executableParts()),
            'nodes' => $nodes,
            'requiredClasses' => array_map(fn (CommandClass $class) => $class->value, $classes),
            'isKnown' => $classification->isKnown(),
            'held' => $this->heldParts($classification),
        ]);
    }

    /**
     * The parts that cannot run yet: an unknown one, or a test, check or build without an approved proven reader.
     * Nothing is pre-filled for them; the request explain opens for each names what is owed.
     *
     * @return list<HeldPartData>
     */
    private function heldParts(Classification $classification): array
    {
        $held = [];

        foreach ($classification->parts as $part) {
            $operation = $part->program === null ? 'unknown' : $part->program->family;

            if (! $part->isKnown()) {
                $code = $part->unresolved === [] ? 'command-unknown' : $part->unresolved[0]->type->value;
                $held[] = new HeldPartData($part->node, $code, $operation, RequestPauseReason::UnknownCommand->value);

                continue;
            }

            foreach ($part->contracts as $contract) {
                if ($contract->reader->isProven() || $this->rules->approvedFor($contract->operation) !== []) {
                    continue;
                }

                $reason = RequestPauseReason::ReaderRequired->value;
                $held[] = new HeldPartData($part->node, 'reader_required', $contract->operation, $reason);
            }
        }

        return $held;
    }

    private function nodeOf(ShellTree $tree, ShellNode $node, Classification $classification): ExplainedNodeData
    {
        $excerpt = $node->type === NodeType::HereDocument
            ? '(here-document body left out)'
            : self::safe($this->sliceWithoutBodies($tree, $node->range));

        $nodeFacts = array_filter($classification->facts(), fn (ClassFact $fact) => $fact->node === $node->id);
        $facts = array_values($nodeFacts);

        $nodeParts = array_filter($classification->parts, fn (PartClassification $part) => $part->node === $node->id);
        $parts = array_values($nodeParts);

        $unresolved = array_merge(...array_map(fn (PartClassification $part) => $part->unresolved, $parts));
        $contracts = $parts[0]->contracts ?? [];
        $program = $parts[0]->program ?? null;
        $redirects = array_map(fn (Redirect $redirect) => $this->redirectOf($tree, $redirect), $node->redirects);
        $classes = array_values(array_unique(array_map(fn (ClassFact $fact) => $fact->class->value, $facts)));
        $classOrigins = array_map(
            fn (ClassFact $fact) => $fact->class->value.' from '.$fact->origin->reference(),
            $facts,
        );
        $unresolvedTexts = array_map(
            fn (UnresolvedFact $fact) => "{$fact->type->value}: {$this->texts->render($fact->reason)}",
            $unresolved,
        );
        $contractDescriptions = array_map(fn (VerificationContract $contract) => $contract->description(), $contracts);
        $descriptions = array_merge(...$contractDescriptions);

        return new ExplainedNodeData(
            $node->id,
            $node->type->value,
            $node->isRoot ? null : $node->parent,
            $excerpt,
            $redirects,
            $program?->family,
            $program === null ? null : self::safe($program->original),
            $classes,
            $classOrigins,
            $unresolvedTexts,
            $parts === [] ? null : $parts[0]->purpose->label(),
            $descriptions,
        );
    }

    /**
     * The source of a range with every here-document body inside it replaced by a marker.
     */
    private function sliceWithoutBodies(ShellTree $tree, SourceRange $range): string
    {
        $text = '';
        $at = $range->start;

        foreach ($tree->nodes as $node) {
            $inside = $node->range->start >= $at && $node->range->end <= $range->end;

            if ($node->type !== NodeType::HereDocument || ! $inside) {
                continue;
            }

            $text .= substr($tree->source, $at, $node->range->start - $at).'(here-document body left out)';
            $at = $node->range->end;
        }

        return $text.substr($tree->source, $at, $range->end - $at);
    }

    private function redirectOf(ShellTree $tree, Redirect $redirect): string
    {
        $target = $redirect->target instanceof HereDocument
            ? "here-document ending at {$redirect->target->delimiter}"
            : self::safe($redirect->target->range->slice($tree->source));

        return "{$redirect->type->value} {$redirect->descriptor} {$target}";
    }

    /**
     * The text with control characters shown as escapes and cut to a readable length.
     */
    private static function safe(string $text): string
    {
        $escaped = addcslashes($text, "\0..\37\177");

        if (strlen($escaped) > self::EXCERPT_BYTES) {
            return substr($escaped, 0, self::EXCERPT_BYTES).'...';
        }

        return $escaped;
    }
}
