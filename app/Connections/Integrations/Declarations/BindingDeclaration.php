<?php

declare(strict_types=1);

namespace App\Connections\Integrations\Declarations;

use App\Connections\Integrations\Enums\ValueType;
use App\Connections\Integrations\ManifestFields;

/**
 * A public value read by JSON pointer from what one of the module's operations answers.
 */
final readonly class BindingDeclaration
{
    private function __construct(
        public string $key,
        public string $source,
        public string $pointer,
        public ValueType $type,
    ) {}

    /**
     * @param  list<string>  $operations  the keys of the module's actions and handlers
     */
    public static function read(ManifestFields $fields, array $operations): self
    {
        $fields->onlyMembers(['key', 'source', 'pointer', 'type']);
        $source = ModuleKeys::operation($fields, 'source');

        if (! in_array($source, $operations, true)) {
            throw $fields->refusal('source', 'the module has no such action or handler');
        }

        return new self(
            ModuleKeys::operation($fields, 'key'),
            $source,
            JsonPointers::one($fields, 'pointer'),
            $fields->oneOf('type', ValueType::class),
        );
    }
}
