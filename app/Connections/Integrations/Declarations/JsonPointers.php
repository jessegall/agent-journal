<?php

declare(strict_types=1);

namespace App\Connections\Integrations\Declarations;

use App\Connections\Integrations\ManifestFields;

/**
 * Reads an object of JSON pointers by name, each a pointer into a provider's answer such as /data/viewer/id.
 */
final class JsonPointers
{
    private const string POINTER = '#^(/([^/~]|~[01])*)+$#';

    /**
     * @return array<string, string>
     */
    public static function read(ManifestFields $fields, string $name): array
    {
        $object = $fields->object($name);
        $pointers = [];

        foreach ($object->names() as $member) {
            $pointers[$member] = $object->matching($member, self::POINTER, 'a JSON pointer');
        }

        return $pointers;
    }

    public static function one(ManifestFields $fields, string $name): string
    {
        return $fields->matching($name, self::POINTER, 'a JSON pointer');
    }
}
