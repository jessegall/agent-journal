<?php

declare(strict_types=1);

namespace Tests\Support\ExtensionChanges;

use PHPStan\PhpDocParser\Ast\NodeTraverser;
use PHPStan\PhpDocParser\Ast\PhpDoc\PhpDocNode;
use PHPStan\PhpDocParser\Ast\Type\TypeNode;
use PHPStan\PhpDocParser\Lexer\Lexer;
use PHPStan\PhpDocParser\Parser\ConstExprParser;
use PHPStan\PhpDocParser\Parser\PhpDocParser;
use PHPStan\PhpDocParser\Parser\TokenIterator;
use PHPStan\PhpDocParser\Parser\TypeParser;
use PHPStan\PhpDocParser\ParserConfig;
use Tools\Refactoring\PHP\Support\DocumentTypeNameVisitor;

/**
 * The types a doc comment gives, written with full class names or with short ones.
 */
final class TypeText
{
    private readonly Lexer $lexer;

    private readonly PhpDocParser $parser;

    public function __construct()
    {
        $config = new ParserConfig([]);
        $constants = new ConstExprParser($config);

        $this->lexer = new Lexer($config);
        $this->parser = new PhpDocParser($config, new TypeParser($config, $constants), $constants);
    }

    /**
     * The doc comment's types by what they type: a parameter with its dollar sign, return or var.
     *
     * @param  string  $comment  empty for none
     * @param  array<string, string>  $imports  the full name of each imported name, by the name
     * @param  string  $namespace
     * @return array<string, array{full: string, short: string}>
     */
    public function typesIn(string $comment, array $imports, string $namespace): array
    {
        if ($comment === '') {
            return [];
        }

        $full = $this->typedBy($comment, static function (string $name) use ($imports, $namespace): string {
            if (str_starts_with($name, '\\')) {
                return ltrim($name, '\\');
            }

            [$first, $rest] = array_pad(explode('\\', $name, 2), 2, '');
            $resolved = $imports[$first] ?? ($namespace === '' ? $first : "{$namespace}\\{$first}");

            return $rest === '' ? $resolved : "{$resolved}\\{$rest}";
        });

        $short = $this->typedBy($comment, static fn (string $name): string => basename(str_replace('\\', '/', $name)));

        return array_combine(array_keys($full), array_map(
            static fn (string $type, string $shown): array => ['full' => $type, 'short' => $shown],
            $full,
            $short,
        ));
    }

    /**
     * @param  string  $comment
     * @param  \Closure(string): string  $map
     * @return array<string, string>
     */
    private function typedBy(string $comment, \Closure $map): array
    {
        $node = $this->parser->parse(new TokenIterator($this->lexer->tokenize($comment)));
        $types = [];

        foreach ($node->getParamTagValues() as $tag) {
            $types[$tag->parameterName] = $this->written($tag->type, $node, $map);
        }

        foreach ($node->getReturnTagValues() as $tag) {
            $types['return'] = $this->written($tag->type, $node, $map);
        }

        foreach ($node->getVarTagValues() as $tag) {
            $types['var'] = $this->written($tag->type, $node, $map);
        }

        return $types;
    }

    /**
     * @param  TypeNode  $type
     * @param  PhpDocNode  $document
     * @param  \Closure(string): string  $map
     * @return string
     */
    private function written(TypeNode $type, PhpDocNode $document, \Closure $map): string
    {
        $templates = array_map(static fn ($tag): string => $tag->name, $document->getTemplateTagValues());
        $traverser = new NodeTraverser([
            new DocumentTypeNameVisitor(static fn (string $name): string => in_array($name, $templates, true) ? $name : $map($name)),
        ]);

        [$mapped] = $traverser->traverse([$type]);

        return (string) $mapped;
    }
}
