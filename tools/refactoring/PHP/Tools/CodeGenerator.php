<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools;

use App\Engine\Options\Some;
use PhpParser\Node;
use PhpParser\Node\Attribute;
use PhpParser\Node\Scalar\String_;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * A refactor tool that writes code: it writes each file its generate() gives, every one carrying #[Generated] with
 * its key, and deletes every other file that carries its key, so a moved or removed source leaves nothing behind.
 */
abstract class CodeGenerator extends RefactorTool
{
    /**
     * The attribute every generated class carries.
     */
    public const string ATTRIBUTE = 'App\Engine\Attributes\Generated';

    /**
     * The key the generator marks its classes with.
     */
    abstract public static function key(): string;

    /**
     * Changes what the sources need and gives each file the generator writes, by path, with its code.
     *
     * @param  CodebaseTree  $tree
     * @return array<string, string>
     */
    abstract protected function generate(CodebaseTree $tree): array;

    /**
     * Writes the generated files and deletes every other file that carries the generator's key.
     */
    protected function writeGenerated(CodebaseTree $tree): void
    {
        $files = $this->generate($tree);

        foreach ($files as $path => $code) {
            $file = $tree->textFile($path);

            if (! $file->codeAsRead()->isSameAs(new Some($code))) {
                $file->rewriteText($code);
            }
        }

        foreach ([
            ...$tree->files(['Generated']),
            ...$tree->generatedFiles(),
        ] as $file) {
            if (! isset($files[$file->path]) && self::keyOf($file) === static::key()) {
                $file->delete();
            }
        }
    }

    /**
     * Whether a generator wrote the file: a class in it carries #[Generated].
     */
    public static function isGenerated(TreeFile $file): bool
    {
        return self::keyOf($file) !== null;
    }

    /**
     * The key of the #[Generated] attribute in the file; none when it carries none.
     */
    private static function keyOf(TreeFile $file): string|null
    {
        foreach ($file->find(static fn (Node $node): bool => $node instanceof Attribute) as $attribute) {
            $value = $attribute instanceof Attribute ? ($attribute->args[0]->value ?? null) : null;
            $isGenerated = $attribute instanceof Attribute && CodebaseTree::resolvedNameOf($attribute->name) === self::ATTRIBUTE;

            if ($isGenerated && $value instanceof String_) {
                return $value->value;
            }
        }

        return null;
    }
}
