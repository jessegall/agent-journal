<?php

declare(strict_types=1);

namespace App\Connections\Integrations\Declarations;

use App\Connections\Integrations\IntegrationProvider;
use App\Connections\Integrations\ManifestFields;
use Illuminate\Support\Str;

/**
 * The PHP classes a module may name: its own, in JournalIntegrations followed by its key in studly case, and as its
 * provider also the journal's shared IntegrationProvider.
 */
final class ModuleClasses
{
    private const string CLASS_NAME = '~^[A-Za-z_][A-Za-z0-9_]*(\\\\[A-Za-z_][A-Za-z0-9_]*)+$~';

    public static function namespaceOf(string $moduleKey): string
    {
        return 'JournalIntegrations\\'.Str::studly($moduleKey).'\\';
    }

    /**
     * @return class-string
     */
    public static function in(ManifestFields $fields, string $name, string $namespace): string
    {
        $class = $fields->matching($name, self::CLASS_NAME, 'a PHP class name');

        if (! str_starts_with($class, $namespace)) {
            throw $fields->refusal($name, "it is not a class of the module's namespace {$namespace}");
        }

        /**
         * @var class-string $class
         */
        return $class;
    }

    /**
     * @return class-string
     */
    public static function provider(ManifestFields $fields, string $namespace): string
    {
        if ($fields->string('provider') === IntegrationProvider::class) {
            return IntegrationProvider::class;
        }

        return self::in($fields, 'provider', $namespace);
    }
}
