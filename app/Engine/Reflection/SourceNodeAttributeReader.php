<?php

declare(strict_types=1);

namespace App\Engine\Reflection;

use Spatie\TypeScriptTransformer\PhpNodes\PhpClassNode;
use Spatie\TypeScriptTransformer\PhpNodes\PhpPropertyNode;
use WeakMap;

/**
 * Whether a TypeScript transformer's source node (a class or a property, read natively or from source without loading
 * it) carries an attribute, read through the node's own API once per node and attribute. The answers are stored by
 * node and never join the class-name catalogue.
 */
final class SourceNodeAttributeReader
{
    /**
     * Each node's answers by the attribute class requested.
     *
     * @var WeakMap<PhpClassNode|PhpPropertyNode, array<string, bool>>
     */
    private WeakMap $replies;

    public function __construct()
    {
        $this->replies = new WeakMap();
    }

    /**
     * Whether the node carries at least one attribute of exactly this class.
     *
     * @param  PhpClassNode|PhpPropertyNode  $node
     * @param  class-string  $attribute
     * @return bool
     */
    public function hasAttribute(PhpClassNode|PhpPropertyNode $node, string $attribute): bool
    {
        $replies = isset($this->replies[$node]) ? $this->replies[$node] : [];

        if (! $this->hasAttributeReply($attribute, $replies)) {
            $replies[$attribute] = $node->getAttributes($attribute) !== [];

            $this->replies[$node] = $replies;
        }

        return $replies[$attribute];
    }

    /**
     * The named argument of the first attribute of this class the node carries; call carries() first.
     *
     * @param  PhpClassNode|PhpPropertyNode  $node
     * @param  class-string  $attribute
     * @param  string  $name
     * @return mixed
     */
    public function argument(PhpClassNode|PhpPropertyNode $node, string $attribute, string $name): mixed
    {
        return $node->getAttributes($attribute)[0]->getArgument($name);
    }

    /**
     * Whether the replies hold an answer for the attribute.
     *
     * @param  string  $attribute
     * @param  array<array-key, mixed>  $replies
     * @return bool
     */
    private function hasAttributeReply(string $attribute, array $replies): bool
    {
        return array_key_exists($attribute, $replies);
    }
}
