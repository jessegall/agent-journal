<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\CodeStyle;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Override;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Validators\CodeStyle\MixedDocumentationValidator;
use Tests\Architecture\Validators\CodeStyle\OverrideAttributeValidator;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\DocumentedType;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Fixes what MixedDocumentationValidator finds. Where every method of a class fills in a contract and the few doc blocks say nothing the
 * contract does not, those go. In any other class each method without one gets a doc block: {@inheritDoc} when it overrides
 * another, or else its return type. Takes no arguments.
 */
final class MethodDocumentationWriter extends RefactorTool
{
    /**
     * The tag.
     */
    private const string TAG = '/^\s*\*\s*(@\w.*?)\s*$/m';

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->makeAlike(...),
        ];
    }

    /**
     * Gives every mixed class doc blocks on all its methods, or on none.
     */
    private function makeAlike(CodebaseTree $tree): void
    {
        foreach ($tree->files(['/**']) as $file) {
            $mixed = array_filter($file->nodesOf(ClassLike::class), MixedDocumentationValidator::isMixed(...));

            if ($mixed === [] || $file->hasNewCode()) {
                continue;
            }

            $lines = explode("\n", $file->code);

            foreach ($mixed as $class) {
                $lines = self::canDropBlocks($class) ? self::withoutBlocks($lines, $class) : self::withBlocks($lines, $file, $class);
            }

            $file->rewriteText(implode("\n", array_filter($lines, is_string(...))));
        }
    }

    /**
     * Whether all methods override another, few have a doc block, and no block holds a tag the overridden method lacks.
     */
    private static function canDropBlocks(ClassLike $class): bool
    {
        $documented = MixedDocumentationValidator::documentedMethodsOf($class);
        $bare = MixedDocumentationValidator::bareMethodsOf($class);

        if (count($documented) > count($bare)) {
            return false;
        }

        $isRepeated = self::repeatsContract($class, ?);

        $methods = [
            ...$documented,
            ...$bare,
        ];

        return array_all($methods, OverrideAttributeValidator::isMarked(...)) && array_all($documented, $isRepeated);
    }

    /**
     * Whether each tag of the method's doc block stands in the doc block of a method it overrides too.
     */
    private static function repeatsContract(ClassLike $class, ClassMethod $method): bool
    {
        $contract = implode("\n", OverrideAttributeValidator::overriddenCommentsOf($class, $method->name->toString()));

        return array_diff(self::tagsOf((string) $method->getDocComment()?->getText()), self::tagsOf($contract)) === [];
    }

    /**
     * The tags of the comment, each with its text.
     *
     * @param  string  $comment
     * @return list<string>
     */
    private static function tagsOf(string $comment): array
    {
        preg_match_all(self::TAG, $comment, $tags);

        return $tags[1];
    }

    /**
     * The lines of the file, with none in place of each line of the class's doc blocks.
     *
     * @param  array<int, string|null>  $lines
     * @param  ClassLike  $class
     * @return array<int, string|null>
     */
    private static function withoutBlocks(array $lines, ClassLike $class): array
    {
        foreach (MixedDocumentationValidator::documentedMethodsOf($class) as $method) {
            $comment = $method->getDocComment();

            foreach ($comment === null ? [] : range($comment->getStartLine(), $comment->getEndLine()) as $line) {
                $lines[$line - 1] = null;
            }
        }

        return $lines;
    }

    /**
     * The lines of the file, with a doc block above each method of the class that has none.
     *
     * @param  array<int, string|null>  $lines
     * @param  TreeFile  $file
     * @param  ClassLike  $class
     * @return array<int, string|null>
     */
    private static function withBlocks(array $lines, TreeFile $file, ClassLike $class): array
    {
        foreach (MixedDocumentationValidator::bareMethodsOf($class) as $method) {
            $index = $method->getStartLine() - 1;
            $line = (string) $lines[$index];
            $indent = substr($line, 0, strspn($line, ' '));

            foreach (self::textFor($file, $method) as $text) {
                $lines[$index] = "{$indent}/**\n{$indent} * {$text}\n{$indent} */\n{$line}";
            }
        }

        return $lines;
    }

    /**
     * What a method's new doc block says; none for a method that declares no return type and overrides none.
     *
     * @param  TreeFile  $file
     * @param  ClassMethod  $method
     * @return Option<string>
     */
    private static function textFor(TreeFile $file, ClassMethod $method): Option
    {
        if (OverrideAttributeValidator::isMarked($method)) {
            return new Some('{@inheritDoc}');
        }

        if ($method->returnType === null) {
            return new None();
        }

        $type = DocumentedType::of($file, $method->returnType);

        return new Some("@return {$type}");
    }

    // ----------[ Tests ]----------

    /**
     * {@inheritDoc}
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
                        'A lone block that repeats the contract goes; any other class gets a block on every method.',
                        new MethodDocumentationWriter(),
                        [
                            'tests/Fixtures/RefactorTools/DocBlocks/Shelves.php',
                        ],
                    ),
                ];
            }
        };
    }
}
