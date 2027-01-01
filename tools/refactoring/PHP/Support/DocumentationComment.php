<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Closure;
use Illuminate\Support\Str;
use PHPStan\PhpDocParser\Ast\AbstractNodeVisitor;
use PHPStan\PhpDocParser\Ast\Node;
use PHPStan\PhpDocParser\Ast\NodeTraverser;
use PHPStan\PhpDocParser\Ast\NodeVisitor\CloningVisitor;
use PHPStan\PhpDocParser\Ast\PhpDoc\GenericTagValueNode;
use PHPStan\PhpDocParser\Ast\PhpDoc\ParamTagValueNode;
use PHPStan\PhpDocParser\Ast\PhpDoc\PhpDocChildNode;
use PHPStan\PhpDocParser\Ast\PhpDoc\PhpDocNode;
use PHPStan\PhpDocParser\Ast\PhpDoc\PhpDocTagNode;
use PHPStan\PhpDocParser\Ast\PhpDoc\PhpDocTextNode;
use PHPStan\PhpDocParser\Ast\PhpDoc\ReturnTagValueNode;
use PHPStan\PhpDocParser\Ast\Type\CallableTypeNode;
use PHPStan\PhpDocParser\Ast\Type\GenericTypeNode;
use PHPStan\PhpDocParser\Ast\Type\IdentifierTypeNode;
use PHPStan\PhpDocParser\Ast\Type\NullableTypeNode;
use PHPStan\PhpDocParser\Ast\Type\TypeNode;
use PHPStan\PhpDocParser\Ast\Type\UnionTypeNode;
use PHPStan\PhpDocParser\Lexer\Lexer;
use PHPStan\PhpDocParser\Parser\ConstExprParser;
use PHPStan\PhpDocParser\Parser\PhpDocParser;
use PHPStan\PhpDocParser\Parser\TokenIterator;
use PHPStan\PhpDocParser\Parser\TypeParser;
use PHPStan\PhpDocParser\ParserConfig;
use PHPStan\PhpDocParser\Printer\Printer;
use ReflectionClass;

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
        $separated = $tags === [] ? $text : $text.PHP_EOL;
        $children = Option::fromValue($text)->isEmpty() ? [] : [new PhpDocTextNode($separated)];

        foreach ($tags as $name => $value) {
            $children[] = new PhpDocTagNode($name, new GenericTagValueNode($value));
        }

        return new Printer()->print(new PhpDocNode($children));
    }

    /**
     * The comment with a @var line of the generic type added, or a comment of that line alone when there is none.
     *
     * @param  string  $type  the generic type's name, such as Option
     * @param  string  $argument  the type it holds, such as string
     * @param  Option<string>  $comment
     * @return string
     */
    public static function withVar(string $type, string $argument, Option $comment = new None()): string
    {
        $generic = new GenericTypeNode(new IdentifierTypeNode($type), [new IdentifierTypeNode($argument)]);

        $varComment = new Printer()->print(
            new PhpDocNode([new PhpDocTagNode('@var', new GenericTagValueNode((string) $generic))]),
        );

        [$tag] = self::parse($varComment)->children;

        if ($comment->isEmpty()) {
            return $varComment;
        }

        $config = new ParserConfig([
            'lines' => true,
            'indexes' => true,
        ]);

        $tokens = new TokenIterator(new Lexer($config)->tokenize($comment->get()));
        $constants = new ConstExprParser($config);
        $original = new PhpDocParser($config, new TypeParser($config, $constants), $constants)->parse($tokens);

        $traverser = new NodeTraverser([new CloningVisitor()]);
        /**
         * @var PhpDocNode $changed
         */
        [$changed] = $traverser->traverse([$original]);

        $changed->children[] = $tag;

        return new Printer()->printFormatPreserving($changed, $original, $tokens);
    }

    /**
     * The comment with its line of the tag set to the value, such as @extends Command<null>, in place of any it had, or a
     * comment of that line alone when there is none.
     *
     * @param  string  $name  the tag, such as @extends
     * @param  string  $value
     * @param  Option<string>  $comment
     * @return string
     */
    public static function withTag(string $name, string $value, Option $comment = new None()): string
    {
        $tag = new PhpDocTagNode($name, new GenericTagValueNode($value));

        if ($comment->isEmpty()) {
            return new Printer()->print(new PhpDocNode([$tag]));
        }

        $config = new ParserConfig([
            'lines' => true,
            'indexes' => true,
        ]);

        $tokens = new TokenIterator(new Lexer($config)->tokenize($comment->get()));
        $constants = new ConstExprParser($config);
        $original = new PhpDocParser($config, new TypeParser($config, $constants), $constants)->parse($tokens);

        $traverser = new NodeTraverser([new CloningVisitor()]);
        /**
         * @var PhpDocNode $changed
         */
        [$changed] = $traverser->traverse([$original]);

        $children = array_filter(
            $changed->children,
            static fn (PhpDocChildNode $child): bool => ! self::isTagNamed($child, $name),
        );

        $kept = array_values($children);

        $last = $kept === [] ? null : $kept[array_key_last($kept)];

        if ($last instanceof PhpDocTextNode && $changed->getTags() === []) {
            $last->text .= PHP_EOL;
        }

        $changed->children = [...$kept, $tag];

        return new Printer()->printFormatPreserving($changed, $original, $tokens);
    }

    /**
     * The comment with each class name of its types given the name the map returns, its form kept.
     *
     * @param  string  $comment
     * @param  Closure(string): string  $map
     * @return string
     */
    public static function withTypeNames(string $comment, Closure $map): string
    {
        $config = new ParserConfig([
            'lines' => true,
            'indexes' => true,
        ]);

        $tokens = new TokenIterator(new Lexer($config)->tokenize($comment));
        $constants = new ConstExprParser($config);
        $original = new PhpDocParser($config, new TypeParser($config, $constants), $constants)->parse($tokens);
        $cloned = new NodeTraverser([new CloningVisitor()])->traverse([$original]);
        /**
         * @var PhpDocNode $changed
         */
        [$changed] = new NodeTraverser([new DocumentTypeNameVisitor($map)])->traverse($cloned);

        return new Printer()->printFormatPreserving($changed, $original, $tokens);
    }

    /**
     * Every name the types of the comment hold, such as Option and string of Option<string>.
     *
     * @param  string  $comment
     * @return list<string>
     */
    public static function typeNamesOf(string $comment): array
    {
        $names = [];

        self::withTypeNames($comment, static function (string $name) use (&$names): string {
            $names[] = $name;

            return $name;
        });

        return $names;
    }

    /**
     * Every generic type the comment names, such as Option<string>, also one inside another.
     *
     * @param  string  $comment
     * @return list<GenericTypeNode>
     */
    public static function genericTypesOf(string $comment): array
    {
        $collector = new GenericTypeCollector();

        new NodeTraverser([$collector])->traverse([self::parse($comment)]);

        return $collector->types;
    }

    /**
     * The comment's sentences without its tags.
     */
    public static function textOf(string $comment): string
    {
        $texts = [];

        foreach (self::parse($comment)->children as $child) {
            if ($child instanceof PhpDocTextNode) {
                $texts[] = trim($child->text);
            }
        }

        return trim(implode(PHP_EOL, $texts));
    }

    /**
     * The value of the comment's first line of the tag, such as TReturn for @template TReturn; none without one.
     */
    public static function tagValueOf(string $comment, string $name): string|null
    {
        $tags = array_values(self::parse($comment)->getTagsByName($name));

        if ($tags === []) {
            return null;
        }

        return (string) $tags[0]->value;
    }

    /**
     * The type the comment's @extends line gives, none when it has no such line.
     */
    public static function extendedTypeOf(string $comment): TypeNode|null
    {
        $extended = self::parse($comment)->getExtendsTagValues();

        if ($extended === []) {
            return null;
        }

        return $extended[0]->type;
    }

    /**
     * The type the comment's @return line gives, none when it has no such line.
     */
    public static function returnTypeOf(string $comment): TypeNode|null
    {
        $returns = self::parse($comment)->getReturnTagValues();

        if ($returns === []) {
            return null;
        }

        return $returns[0]->type;
    }

    /**
     * The type a property's own @var line gives it, which names no variable; none when it has no such line.
     */
    public static function propertyTypeOf(string $comment): TypeNode|null
    {
        foreach (self::parse($comment)->getVarTagValues() as $tag) {
            if (Option::fromValue($tag->variableName)->isEmpty()) {
                return $tag->type;
            }
        }

        return null;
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
     * The comment with its @param lines replaced by one per parameter in order, each with its type and the description
     * an old line of that name had; they stand where the first old one stood, or before the first tag.
     *
     * @param  string  $comment
     * @param  array<string, string>  $types  the type of each parameter, by its name without its $
     * @return string
     */
    public static function withParameters(string $comment, array $types): string
    {
        $node = self::parse($comment);
        $descriptions = [];

        foreach ($node->getParamTagValues() as $tag) {
            $descriptions[ltrim($tag->parameterName, '$')] = $tag->description;
        }

        $parameters = [];

        foreach ($types as $name => $type) {
            $description = (string) ($descriptions[$name] ?? null);
            $value = new ParamTagValueNode(self::typeOf($type), false, '$'.$name, $description, false);

            $parameters[] = new PhpDocTagNode('@param', $value);
        }

        $children = [];
        $isPlaced = false;

        foreach ($node->children as $child) {
            $isParameter = $child instanceof PhpDocTagNode && $child->value instanceof ParamTagValueNode;
            $isFirstTag = $child instanceof PhpDocTagNode && ! $isPlaced;

            if ($isFirstTag) {
                array_push($children, ...$parameters);

                $isPlaced = true;
            }

            if (! $isParameter) {
                $children[] = $child;
            }
        }

        if (! $isPlaced) {
            array_push($children, ...$parameters);
        }

        return new Printer()->print(new PhpDocNode($children));
    }

    /**
     * The comment with the type of that parameter written as an Option: T|null becomes Option<T>.
     */
    public static function withOptionParameter(string $comment, string $parameter): string
    {
        $node = self::parse($comment);

        foreach ($node->getParamTagValues() as $tag) {
            if ($tag->parameterName === '$'.$parameter) {
                $option = new IdentifierTypeNode(new ReflectionClass(Option::class)->getShortName());

                $tag->type = new GenericTypeNode($option, [self::withoutNull($tag->type)]);
            }
        }

        return new Printer()->print($node);
    }

    /**
     * The comment with the type of its @return line made an Option of what it holds besides null; as it is when it has
     * no such line.
     */
    public static function withOptionReturn(string $comment): string
    {
        $node = self::parse($comment);

        foreach ($node->getReturnTagValues() as $tag) {
            $option = new IdentifierTypeNode(new ReflectionClass(Option::class)->getShortName());

            $tag->type = new GenericTypeNode($option, [self::withoutNull($tag->type)]);
        }

        return new Printer()->print($node);
    }

    /**
     * The type without its null.
     */
    private static function withoutNull(TypeNode $type): TypeNode
    {
        if ($type instanceof NullableTypeNode) {
            return $type->type;
        }

        if (! $type instanceof UnionTypeNode) {
            return $type;
        }

        $types = array_values(array_filter($type->types, static fn (TypeNode $joined): bool => (string) $joined !== 'null'));

        if (count($types) === count($type->types)) {
            return $type;
        }

        if (count($types) === 1) {
            return $types[0];
        }

        return new UnionTypeNode($types);
    }

    /**
     * The type node of a type written as text.
     */
    private static function typeOf(string $type): TypeNode
    {
        $config = new ParserConfig([]);
        $tokens = new TokenIterator(new Lexer($config)->tokenize($type));

        return new TypeParser($config, new ConstExprParser($config))->parse($tokens);
    }

    /**
     * The type the comment's @param line gives the parameter of that name, none when it has no such line.
     */
    public static function parameterTypeNodeOf(string $comment, string $parameter): TypeNode|null
    {
        foreach (self::parse($comment)->getParamTagValues() as $tag) {
            if ($tag->parameterName === "\${$parameter}") {
                return $tag->type;
            }
        }

        return null;
    }

    /**
     * The type node each @param tag gives its parameter, by name without the dollar sign.
     *
     * @return array<string, TypeNode>
     */
    public static function parameterTypeNodesOf(string $comment): array
    {
        $types = [];

        foreach (self::parse($comment)->getParamTagValues() as $tag) {
            $types[ltrim($tag->parameterName, '$')] = $tag->type;
        }

        return $types;
    }

    /**
     * The object types a documented value can hold.
     *
     * @return list<string>
     */
    public static function valueClassNamesIn(TypeNode $type): array
    {
        $names = [];
        $record = new DocumentTypeNameVisitor(static function (string $name) use (&$names): string {
            $names[] = $name;

            return $name;
        });

        $skipNames = new class extends AbstractNodeVisitor
        {
            #[\Override]
            public function enterNode(Node $node): int|null
            {
                if ($node instanceof CallableTypeNode || ($node instanceof GenericTypeNode && in_array(
                    $node->type->name,
                    ['class-string', 'interface-string', 'trait-string', 'enum-string', 'key-of', 'value-of'],
                    true,
                ))) {
                    return NodeTraverser::DONT_TRAVERSE_CHILDREN;
                }

                return null;
            }
        };

        new NodeTraverser([$skipNames, $record])->traverse([$type]);

        return $names;
    }

    /**
     * The type each @param tag of the comment gives its parameter, by the parameter's name without its $.
     *
     * @param  string  $comment
     * @return array<string, string>
     */
    public static function parameterTypesOf(string $comment): array
    {
        return array_map(static fn (TypeNode $type): string => (string) $type, self::parameterTypeNodesOf($comment));
    }

    /**
     * The @param line of each parameter the comment describes, by the parameter's name without its $: its type, its name
     * and its description, which stands on one line.
     *
     * @param  string  $comment
     * @return array<string, string>
     */
    public static function parameterLinesOf(string $comment): array
    {
        $printer = new Printer();
        $lines = [];

        foreach (self::parse($comment)->getParamTagValues() as $tag) {
            $type = $printer->print($tag->type);

            $lines[ltrim($tag->parameterName, '$')] = rtrim("@param  {$type}  {$tag->parameterName}  ".Str::squish($tag->description));
        }

        return $lines;
    }

    /**
     * Whether the comment declares the property as one that may hold nothing: its type is an Option or includes null.
     */
    public static function canPropertyBeEmpty(string $comment, string $property): bool
    {
        $node = self::parse($comment);
        $options = [class_basename(Option::class), class_basename(ClearableOption::class)];

        foreach ([...$node->getPropertyTagValues(), ...$node->getPropertyReadTagValues()] as $tag) {
            if ($tag->propertyName === '$'.$property) {
                $isOption = $tag->type instanceof GenericTypeNode
                    && in_array(class_basename((string) $tag->type->type), $options, true);

                return $isOption || self::withoutNull($tag->type) !== $tag->type;
            }
        }

        return false;
    }

    /**
     * The comment without its @return lines, or none when nothing else is left in it.
     */
    public static function withoutReturn(string $comment): string|null
    {
        $config = new ParserConfig([
            'lines' => true,
            'indexes' => true,
        ]);

        $tokens = new TokenIterator(new Lexer($config)->tokenize($comment));
        $constants = new ConstExprParser($config);
        $original = new PhpDocParser($config, new TypeParser($config, $constants), $constants)->parse($tokens);

        $traverser = new NodeTraverser([new CloningVisitor()]);
        /**
         * @var PhpDocNode $changed
         */
        [$changed] = $traverser->traverse([$original]);

        $changed->children = array_values(array_filter($changed->children, self::isNoReturnTag(...)));

        $text = trim(implode(array_map(strval(...), $changed->children)));

        if (Option::fromValue($text)->isEmpty()) {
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
     * Whether the child is a line of the tag.
     */
    private static function isTagNamed(PhpDocChildNode $child, string $name): bool
    {
        return $child instanceof PhpDocTagNode && $child->name === $name;
    }

    /**
     * Whether the comment has a line of the tag.
     */
    public static function hasTag(string $comment, string $name): bool
    {
        return self::parse($comment)->getTagsByName($name) !== [];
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
        $config = new ParserConfig([
            'lines' => true,
            'indexes' => true,
        ]);

        $tokens = new TokenIterator(new Lexer($config)->tokenize($comment));
        $constants = new ConstExprParser($config);
        $original = new PhpDocParser($config, new TypeParser($config, $constants), $constants)->parse($tokens);

        $traverser = new NodeTraverser([new CloningVisitor()]);
        /**
         * @var PhpDocNode $changed
         */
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

            $changed->children[] = new PhpDocTagNode('@return', new GenericTagValueNode((string) $generator));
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

        if (! $type instanceof GenericTypeNode || (string) $type->type !== 'Generator' || ! isset(
            $type->genericTypes[1],
        )) {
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
