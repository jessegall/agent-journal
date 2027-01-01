<?php

declare(strict_types=1);

namespace Tests\Support\ExtensionChanges;

use PHPStan\PhpDocParser\Ast\Type\ArrayShapeNode;
use PHPStan\PhpDocParser\Ast\Type\ArrayTypeNode;
use PHPStan\PhpDocParser\Ast\Type\GenericTypeNode;
use PHPStan\PhpDocParser\Ast\Type\IdentifierTypeNode;
use PHPStan\PhpDocParser\Ast\Type\IntersectionTypeNode;
use PHPStan\PhpDocParser\Ast\Type\NullableTypeNode;
use PHPStan\PhpDocParser\Ast\Type\TypeNode;
use PHPStan\PhpDocParser\Ast\Type\UnionTypeNode;
use PHPStan\PhpDocParser\Lexer\Lexer;
use PHPStan\PhpDocParser\Parser\ConstExprParser;
use PHPStan\PhpDocParser\Parser\TokenIterator;
use PHPStan\PhpDocParser\Parser\TypeParser;
use PHPStan\PhpDocParser\ParserConfig;

/**
 * Whether one written PHP type takes every value of another; false when the two cannot be compared.
 */
final class TypeCoverage
{
    private readonly Lexer $lexer;

    private readonly TypeParser $parser;

    public function __construct(private readonly Surface $surface)
    {
        $config = new ParserConfig([]);

        $this->lexer = new Lexer($config);
        $this->parser = new TypeParser($config, new ConstExprParser($config));
    }

    /**
     * @param  string  $wide  empty for no type, which takes every value
     * @param  string  $narrow  empty for no type
     */
    public function covers(string $wide, string $narrow): bool
    {
        if ($wide === $narrow) {
            return true;
        }

        if ($narrow === 'void') {
            return false;
        }

        if ($wide === '' || $wide === 'mixed') {
            return true;
        }

        return $narrow !== '' && $this->takes($this->parsed($wide), $this->parsed($narrow));
    }

    private function parsed(string $type): TypeNode
    {
        return $this->parser->parse(new TokenIterator($this->lexer->tokenize($type)));
    }

    private function takes(TypeNode $wide, TypeNode $narrow): bool
    {
        if ((string) $wide === (string) $narrow || (string) $wide === 'mixed') {
            return true;
        }

        if ($narrow instanceof NullableTypeNode) {
            return $this->takes($wide, $narrow->type) && $this->takes($wide, new IdentifierTypeNode('null'));
        }

        if ($narrow instanceof UnionTypeNode) {
            return array_all($narrow->types, fn (TypeNode $part): bool => $this->takes($wide, $part));
        }

        if ($wide instanceof NullableTypeNode) {
            return (string) $narrow === 'null' || $this->takes($wide->type, $narrow);
        }

        if ($wide instanceof UnionTypeNode) {
            return array_any($wide->types, fn (TypeNode $part): bool => $this->takes($part, $narrow));
        }

        if ($wide instanceof IntersectionTypeNode) {
            return array_all($wide->types, fn (TypeNode $part): bool => $this->takes($part, $narrow));
        }

        if ($narrow instanceof IntersectionTypeNode) {
            return array_any($narrow->types, fn (TypeNode $part): bool => $this->takes($wide, $part));
        }

        return match (true) {
            $wide instanceof IdentifierTypeNode => $this->nameTakes($wide->name, $narrow),
            $wide instanceof GenericTypeNode => $this->genericTakes($wide, $narrow),
            $wide instanceof ArrayTypeNode => $narrow instanceof ArrayTypeNode && $this->takes($wide->type, $narrow->type),
            default => false,
        };
    }

    private function nameTakes(string $wide, TypeNode $narrow): bool
    {
        if ($wide === 'array' || $wide === 'iterable') {
            $isArray = $narrow instanceof ArrayTypeNode || $narrow instanceof ArrayShapeNode;
            $name = $narrow instanceof GenericTypeNode ? $narrow->type->name : (string) $narrow;

            return $isArray || in_array($name, ['array', 'list', 'non-empty-array', 'non-empty-list'], true);
        }

        $name = $narrow instanceof GenericTypeNode ? $narrow->type->name : (string) $narrow;

        if ($wide === $name) {
            return true;
        }

        return match ($wide) {
            'bool' => $name === 'true' || $name === 'false',
            'float' => $name === 'int',
            'string' => $name === 'class-string' || $name === 'non-empty-string',
            default => $this->isSubclass($name, $wide),
        };
    }

    private function genericTakes(GenericTypeNode $wide, TypeNode $narrow): bool
    {
        if (! $narrow instanceof GenericTypeNode || count($wide->genericTypes) !== count($narrow->genericTypes)) {
            return false;
        }

        if ($wide->type->name !== $narrow->type->name && ! $this->isSubclass($narrow->type->name, $wide->type->name)) {
            return false;
        }

        return array_all(
            $wide->genericTypes,
            fn (TypeNode $part, int $at): bool => $this->takes($part, $narrow->genericTypes[$at]),
        );
    }

    /**
     * Whether the named class of the new version extends, implements or uses the other.
     */
    private function isSubclass(string $name, string $parent): bool
    {
        $declaration = $this->surface->declarations[$name] ?? null;

        return $declaration !== null && in_array($parent, $this->surface->supertypesOf($declaration), true);
    }
}
