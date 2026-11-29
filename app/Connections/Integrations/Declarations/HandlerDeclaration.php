<?php

declare(strict_types=1);

namespace App\Connections\Integrations\Declarations;

use App\Connections\Integrations\ManifestFields;

/**
 * An operation a module's own PHP class carries out. The class must live in the module's namespace, and nothing of it
 * is loaded until its code is approved.
 */
final readonly class HandlerDeclaration
{
    /**
     * @param  class-string  $class
     */
    private function __construct(public string $key, public string $class) {}

    public static function read(ManifestFields $fields, string $namespace): self
    {
        $fields->onlyMembers(['key', 'class']);

        return new self(ModuleKeys::operation($fields, 'key'), ModuleClasses::in($fields, 'class', $namespace));
    }
}
