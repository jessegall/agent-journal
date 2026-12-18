<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

use App\Engine\Options\Option;
use PHPStan\PhpDocParser\Ast\NodeTraverser;
use PHPStan\PhpDocParser\Ast\NodeVisitor\CloningVisitor;
use PHPStan\PhpDocParser\Ast\PhpDoc\GenericTagValueNode;
use PHPStan\PhpDocParser\Ast\PhpDoc\PhpDocChildNode;
use PHPStan\PhpDocParser\Ast\PhpDoc\PhpDocNode;
use PHPStan\PhpDocParser\Ast\PhpDoc\PhpDocTagNode;
use PHPStan\PhpDocParser\Ast\PhpDoc\PhpDocTextNode;
use PHPStan\PhpDocParser\Ast\PhpDoc\ReturnTagValueNode;
use PHPStan\PhpDocParser\Ast\Type\GenericTypeNode;
use PHPStan\PhpDocParser\Ast\Type\IdentifierTypeNode;
use PHPStan\PhpDocParser\Ast\Type\TypeNode;
use PHPStan\PhpDocParser\Ast\Type\UnionTypeNode;
use PHPStan\PhpDocParser\Lexer\Lexer;
use PHPStan\PhpDocParser\Parser\ConstExprParser;
use PHPStan\PhpDocParser\Parser\PhpDocParser;
use PHPStan\PhpDocParser\Parser\TokenIterator;
use PHPStan\PhpDocParser\Parser\TypeParser;
use PHPStan\PhpDocParser\ParserConfig;
use PHPStan\PhpDocParser\Printer\Printer;

/**
 * Reads and changes doc comments through PHPStan's doc parser, printing a change so the rest of the comment keeps its
 * form, and builds new doc comments from their nodes.
 */
final class DocumentationComment
{
    /**
     * A doc comment of one line of text and the tags given, as "@name" => value.
     *
     * @param  string  $text
     * @param  array<string, string>  $tags
     * @return string
     */
    public static function of(string $text, array $tags): string
    {
        $children = Option::fromText($text)->isEmpty() ? [] : [new PhpDocTextNode($text)];

        if (Option::fromText($text)->isDefined() && $tags !== []) {
            $children[] = new PhpDocTextNode('');
        }

        foreach ($tags as $name => $value) {
            $children[] = new PhpDocTagNode($name, new GenericTagValueNode($value));
        }

        return new Printer()->print(new PhpDocNode($children));
    }

    /**
     * The comment with a @var line of the generic type added, or a comment of that line alone when there is none.
     *
     * @param  Option<string>  $comment
     * @param  string  $type  the generic type's name, such as Option
     * @param  string  $argument  the type it holds, such as string
     * @return string
     */
    public static function withVar(Option $comment, string $type, string $argument): string
    {
        $generic = new GenericTypeNode(new IdentifierTypeNode($type), [
            new IdentifierTypeNode($argument),
        ]);
        $varComment = new Printer()->print(new PhpDocNode([new PhpDocTagNode('@var', new GenericTagValueNode((string) $generic))]));
        [$tag] = self::parse($varComment)->children;

        if ($comment->isEmpty()) {
            return $varComment;
        }

        $config = new ParserConfig(['lines' => true, 'indexes' => true]);
        $tokens = new TokenIterator(new Lexer($config)->tokenize($comment->get()));
        $constants = new ConstExprParser($config);
        $original = new PhpDocParser($config, new TypeParser($config, $constants), $constants)->parse($tokens);

        $traverser = new NodeTraverser([new CloningVisitor()]);
        /** @var PhpDocNode $changed */
        [$changed] = $traverser->traverse([$original]);

        $changed->children[] = $tag;

        return new Printer()->printFormatPreserving($changed, $original, $tokens);
    }

    /**
     * The type the comment's @return line gives, none when it has no such line.
     */
    public static function returnTypeOf(string $comment): TypeNode|null
    {
        $returns = self::parse($comment)->getReturnTagValues();

        return $returns === [] ? null : $returns[0]->type;
    }

    /**
     * The type the comment's @var line gives the variable of that name, none when it has no such line.
     */
    public static function varTypeOf(string $comment, string $variable): TypeNode|null
    {
        foreach (self::parse($comment)->getVarTagValues() as $tag) {
            if ($tag->variableName === "\${$variable}") {
                return $tag->type;
            }
        }

        return null;
    }

    /**
     * The comment's nodes, read by the doc comment parser.
     */
    private static function parse(string $comment): PhpDocNode
    {
        $config = new ParserConfig([]);
        $constants = new ConstExprParser($config);
        $tokens = new TokenIterator(new Lexer($config)->tokenize($comment));

        return new PhpDocParser($config, new TypeParser($config, $constants), $constants)->parse($tokens);
    }

    /**
     * The type each @param tag of the comment gives its parameter, by the parameter's name without its $.
     *
     * @param  string  $comment
     * @return array<string, string>
     */
    public static function parameterTypesOf(string $comment): array
    {
        $config = new ParserConfig([]);
        $tokens = new TokenIterator(new Lexer($config)->tokenize($comment));
        $constants = new ConstExprParser($config);
        $node = new PhpDocParser($config, new TypeParser($config, $constants), $constants)->parse($tokens);
        $types = [];

        foreach ($node->getParamTagValues() as $tag) {
            $types[ltrim($tag->parameterName, '$')] = (string) $tag->type;
        }

        return $types;
    }

    /**
     * The comment without its @return lines, or none when nothing else is left in it.
     */
    public static function withoutReturn(string $comment): string|null
    {
        $config = new ParserConfig(['lines' => true, 'indexes' => true]);
        $tokens = new TokenIterator(new Lexer($config)->tokenize($comment));
        $constants = new ConstExprParser($config);
        $original = new PhpDocParser($config, new TypeParser($config, $constants), $constants)->parse($tokens);

        $traverser = new NodeTraverser([new CloningVisitor()]);
        /** @var PhpDocNode $changed */
        [$changed] = $traverser->traverse([$original]);

        $changed->children = array_values(array_filter($changed->children, self::isNoReturnTag(...)));

        $text = trim(implode(array_map(strval(...), $changed->children)));

        if (Option::fromText($text)->isEmpty()) {
            return null;
        }

        return new Printer()->printFormatPreserving($changed, $original, $tokens);
    }

    /**
     * @param  PhpDocChildNode  $child
     * @return bool
     */
    private static function isNoReturnTag(PhpDocChildNode $child): bool
    {
        return ! $child instanceof PhpDocTagNode || $child->name !== '@return';
    }

    /**
     * The comment with handle()'s generator type: the yielded types added to the generator its @return names, or a
     * new @return Generator<int, yielded, mixed, returned> line.
     *
     * @param  string  $comment
     * @param  list<string>  $yielded
     * @param  string  $returned
     */
    public static function withGeneratorReturn(string $comment, array $yielded, string $returned): string
    {
        $config = new ParserConfig(['lines' => true, 'indexes' => true]);
        $tokens = new TokenIterator(new Lexer($config)->tokenize($comment));
        $constants = new ConstExprParser($config);
        $original = new PhpDocParser($config, new TypeParser($config, $constants), $constants)->parse($tokens);

        $traverser = new NodeTraverser([new CloningVisitor()]);
        /** @var PhpDocNode $changed */
        [$changed] = $traverser->traverse([$original]);
        $returns = $changed->getReturnTagValues();
        $yieldedTypes = array_map(static fn (string $type) => new IdentifierTypeNode($type), $yielded);

        if ($returns === []) {
            $generator = new GenericTypeNode(new IdentifierTypeNode('Generator'), [
                new IdentifierTypeNode('int'),
                self::unionOf($yieldedTypes),
                new IdentifierTypeNode('mixed'),
                new IdentifierTypeNode($returned),
            ]);

            $changed->children[] = new PhpDocTagNode('@return', new ReturnTagValueNode($generator, ''));
        } else {
            self::addYielded($returns[0], $yieldedTypes);
        }

        return new Printer()->printFormatPreserving($changed, $original, $tokens);
    }

    /**
     * @param  ReturnTagValueNode  $return
     * @param  list<TypeNode>  $yieldedTypes
     */
    private static function addYielded(ReturnTagValueNode $return, array $yieldedTypes): void
    {
        $type = $return->type;

        if (! $type instanceof GenericTypeNode || (string) $type->type !== 'Generator' || ! isset($type->genericTypes[1])) {
            return;
        }

        $current = $type->genericTypes[1];
        $members = $current instanceof UnionTypeNode ? array_values($current->types) : [$current];

        $type->genericTypes[1] = self::unionOf([...$members, ...$yieldedTypes]);
    }

    /**
     * @param  list<TypeNode>  $types
     * @return TypeNode
     */
    private static function unionOf(array $types): TypeNode
    {
        if (count($types) === 1) {
            return $types[0];
        }

        return new UnionTypeNode($types);
    }
}
