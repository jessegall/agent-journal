<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Edits;

use App\Engine\Options\Option;
use Override;
use PhpParser\Node;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\NodeFinder;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tools\Refactoring\PHP\Support\ArgumentReceiver;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\ReadsEveryFile;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * Puts a doc comment tag, such as `@deprecated`, on every class, interface, trait and enum of the tree that does not
 * carry it yet: as the last line of its doc comment, or in a doc comment of its own. Limit the tree with --in:
 *
 *   php tools/refactor add-doc-tag "@deprecated" --in=app/Bus [--skip=<regular expression>] [--apply]
 *
 * --skip leaves out every file whose path matches the expression, such as '~/Http/.+/Resolvers/~'.
 */
final class AddDocumentTag extends RefactorTool implements ArgumentReceiver
{

    // ----------[ Steps ]----------

    /**
     * @param  string  $tag  the tag line to put on, such as @deprecated
     * @param  string  $skip  a regular expression of the paths to leave out, or none when empty
     */
    public function __construct(private readonly string $tag, private readonly string $skip = '') {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function fromArguments(array $arguments): static
    {
        $tag = '';
        $skip = '';

        foreach ($arguments as $argument) {
            if (str_starts_with($argument, '--skip=')) {
                $skip = substr($argument, 7);
            } elseif (Option::fromText(trim($argument))->isDefined() && ! str_starts_with($argument, '--') && Option::fromText($tag)->isEmpty()) {
                $tag = trim($argument);
            }
        }

        return new self($tag, $skip);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->addTags(...),
        ];
    }

    /**
     * @param  CodebaseTree  $tree
     * @return void
     */
    #[ReadsEveryFile('it tags every file the skip pattern leaves')]
    private function addTags(CodebaseTree $tree): void
    {
        foreach ($tree->files() as $file) {
            if (Option::fromText($this->skip)->isDefined() && preg_match($this->skip, $file->path) === 1) {
                continue;
            }

            if ($file->committedCode() !== $file->code) {
                continue;
            }

            $code = $file->committedCode();
            $insertions = $this->insertionsIn($file->statements);

            if ($insertions !== []) {
                $file->rewriteText(self::applied($code, $insertions));
            }
        }
    }

    /**
     * The text to put in at each position, for every named type that lacks the tag, the last position first.
     *
     * @param  list<Node>  $statements
     * @return array<int, string>
     */
    private function insertionsIn(array $statements): array
    {
        $types = new NodeFinder()->findInstanceOf($statements, ClassLike::class);
        $insertions = [];

        foreach ($types as $type) {
            if ($type instanceof Class_ && $type->isAnonymous()) {
                continue;
            }

            $document = $type->getDocComment();

            if ($document === null) {
                $start = $type->getStartFilePos();

                $insertions[$start] = "/**\n * {$this->tag}\n */\n";

                continue;
            }

            if (str_contains($document->getText(), $this->tag)) {
                continue;
            }

            $closing = $document->getEndFilePos() - 1;
            $isOneLine = ! str_contains($document->getText(), "\n");

            $insertions[$closing] = $isOneLine ? "\n * {$this->tag}\n " : "*\n * {$this->tag}\n ";
        }

        krsort($insertions);

        return $insertions;
    }

    /**
     * @param  string  $code
     * @param  array<int, string>  $insertions
     * @return string
     */
    private static function applied(string $code, array $insertions): string
    {
        foreach ($insertions as $position => $text) {
            $code = substr($code, 0, $position).$text.substr($code, $position);
        }

        return $code;
    }

    // ----------[ Tests ]----------

    /**
     * The tool on a file with a documented class, an undocumented interface and a trait that has the tag already.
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
                        'each named type gets the tag in its doc comment, and an anonymous class none',
                        AddDocumentTag::fromArguments(['@deprecated']),
                        [
                            'tests/Fixtures/RefactorTools/AddDocTag/Shelf.php',
                        ],
                    ),
                ];
            }
        };
    }
}
