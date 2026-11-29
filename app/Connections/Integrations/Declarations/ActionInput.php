<?php

declare(strict_types=1);

namespace App\Connections\Integrations\Declarations;

use App\Connections\Integrations\Enums\ValueType;
use App\Connections\Integrations\ManifestFields;

/**
 * One input an action takes from its caller, bound into the request as data and never into its address.
 */
final readonly class ActionInput
{
    private function __construct(public string $name, public ValueType $type, public bool $isRequired) {}

    public static function read(ManifestFields $fields): self
    {
        $fields->onlyMembers(['name', 'type', 'required']);

        return new self(
            $fields->matching('name', '~^[a-z][A-Za-z0-9]*$~', 'a plain input name'),
            $fields->oneOf('type', ValueType::class),
            $fields->boolean('required'),
        );
    }
}
