<?php

declare(strict_types=1);

namespace App\Connections\Integrations\Declarations;

use App\Connections\Integrations\ManifestFields;

/**
 * A script of the module run after a journal transition of its accounts, once its code is approved.
 */
final readonly class HookDeclaration
{
    private function __construct(public string $event, public string $script) {}

    /**
     * @param  list<string>  $scripts  the keys of the module's scripts
     */
    public static function read(ManifestFields $fields, array $scripts): self
    {
        $fields->onlyMembers(['event', 'script']);
        $script = ModuleKeys::operation($fields, 'script');

        if (! in_array($script, $scripts, true)) {
            throw $fields->refusal('script', 'the module has no such script');
        }

        return new self(ModuleKeys::operation($fields, 'event'), $script);
    }
}
