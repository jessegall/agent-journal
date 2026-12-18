<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Edits;

use App\Engine\Options\Option;
use App\Engine\Parsing\MatchRemover;
use Override;
use PhpParser\Node;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\NodeFinder;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tools\Refactoring\PHP\Support\ArgumentReceiver;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * Takes a doc comment tag, such as `@deprecated`, off every class, interface, trait and enum of the tree that carries
 * it: the tag's line goes with the empty line before it, and a doc comment left empty goes whole. Limit the tree with
 * --in:
 *
 *   php tools/refactor remove-doc-tag "@deprecated" --in=app/Engine/Docker [--apply]
 */
final class RemoveDocumentTag extends RefactorTool implements ArgumentReceiver
{

    // ----------[ Steps ]----------

    /**
     * @param  string  $tag  the tag line to take off, such as @deprecated
     */
    public function __construct(private readonly string $tag) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function fromArguments(array $arguments): static
    {
        $named = array_filter($arguments, static fn (string $argument) => Option::fromText(trim($argument))->isDefined() && ! str_starts_with($argument, '--'));

        return new self(trim(array_values($named)[0] ?? ''));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->removeTags(...),
        ];
    }

    /**
     * @param  CodebaseTree  $tree
     * @return void
     */
    private function removeTags(CodebaseTree $tree): void
    {
        foreach ($tree->files('@') as $file) {
            if ($file->committedCode() !== $file->code) {
                continue;
            }

            $code = $file->committedCode();
            $replacements = $this->replacementsIn($file->statements);

            if ($replacements === []) {
                continue;
            }

            krsort($replacements);

            foreach ($replacements as $start => [$end, $text]) {
                $code = substr($code, 0, $start).$text.substr($code, $end + 1);
            }

            $file->rewriteText($code);
        }
    }

    /**
     * The new text of each doc comment that carries the tag, by its start, with its end.
     *
     * @param  list<Node>  $statements
     * @return array<int, array{int, string}>
     */
    private function replacementsIn(array $statements): array
    {
        $replacements = [];

        foreach (new NodeFinder()->findInstanceOf($statements, ClassLike::class) as $type) {
            $document = $type->getDocComment();

            if (($type instanceof Class_ && $type->isAnonymous()) || $document === null) {
                continue;
            }

            $text = $document->getText();
            $quoted = preg_quote($this->tag, '/');
            $stripped = MatchRemover::remove('/(\n \*)?\n \* '.$quoted.'[^\n]*/', $text);

            if ($stripped === $text) {
                continue;
            }

            $isEmpty = preg_match('/^\/\*\*\s*\*\/$/', $stripped) === 1;
            $end = $document->getEndFilePos();

            $replacements[$document->getStartFilePos()] = $isEmpty ? [
                $end + 1,
                '',
            ] : [
                $end,
                $stripped,
            ];
        }

        return $replacements;
    }

    // ----------[ Tests ]----------

    /**
     * The tool on a class whose comment keeps its text and an interface whose comment held only the tag.
     */
    #[Override]
    public static function tests(): RefactorToolTestCase
    {
        return new class extends RefactorToolTestCase
        {
            /**
             * @return list<ToolFixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new ToolFixtureCase(
                        'the tag goes, and a comment left empty goes whole',
                        RemoveDocumentTag::fromArguments(['@deprecated']),
                        [
                            'tests/Fixtures/RefactorTools/RemoveDocTag/Shelf.php',
                        ],
                    ),
                ];
            }
        };
    }
}
