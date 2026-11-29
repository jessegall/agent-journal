<?php

declare(strict_types=1);

namespace App\Connections\Integrations\Declarations;

use App\Connections\Integrations\Enums\ValueType;
use App\Connections\Integrations\ManifestFields;

/**
 * One public value an action reads from the provider's answer, by JSON pointer and type.
 */
final readonly class ActionOutput
{
    private function __construct(public string $name, public string $pointer, public ValueType $type) {}

    public static function read(string $name, ManifestFields $fields): self
    {
        $fields->onlyMembers(['pointer', 'type']);

        return new self($name, JsonPointers::one($fields, 'pointer'), $fields->oneOf('type', ValueType::class));
    }
}
