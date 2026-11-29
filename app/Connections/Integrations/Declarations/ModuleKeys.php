<?php

declare(strict_types=1);

namespace App\Connections\Integrations\Declarations;

use App\Connections\Integrations\ManifestFields;

/**
 * The shapes of a module's keys: the module's own key is lowercase words joined by hyphens (gitlab, acme-tracker),
 * and an operation, capability or script key is lowercase words joined by dots (issue.lookup, repository.read).
 */
final class ModuleKeys
{
    public const string MODULE = '~^[a-z]+(-[a-z]+)*$~';

    private const string OPERATION = '~^[a-z]+(\.[a-z]+)*$~';

    public static function module(ManifestFields $fields, string $name): string
    {
        return $fields->matching($name, self::MODULE, 'lowercase words joined by hyphens');
    }

    public static function operation(ManifestFields $fields, string $name): string
    {
        return $fields->matching($name, self::OPERATION, 'lowercase words joined by dots');
    }

    /**
     * @return list<string>
     */
    public static function operations(ManifestFields $fields, string $name): array
    {
        $keys = $fields->texts($name);

        foreach ($keys as $index => $key) {
            if (preg_match(self::OPERATION, $key) !== 1) {
                throw $fields->refusal("{$name}/{$index}", 'it is not lowercase words joined by dots');
            }
        }

        if (count(array_unique($keys)) !== count($keys)) {
            throw $fields->refusal($name, 'it names a key twice');
        }

        return $keys;
    }
}
