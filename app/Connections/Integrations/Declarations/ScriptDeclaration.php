<?php

declare(strict_types=1);

namespace App\Connections\Integrations\Declarations;

use App\Connections\Integrations\ManifestFields;

/**
 * A script of the module, in its scripts folder, run only when named and only once its code is approved.
 */
final readonly class ScriptDeclaration
{
    private const array RUNTIMES = ['php'];

    private const int LONGEST_TIMEOUT_SECONDS = 60;

    private function __construct(
        public string $key,
        public string $path,
        public string $runtime,
        public int $timeoutSeconds,
    ) {}

    public static function read(ManifestFields $fields): self
    {
        $fields->onlyMembers(['key', 'path', 'runtime', 'timeoutSeconds']);
        $runtime = $fields->string('runtime');
        $timeout = $fields->integer('timeoutSeconds');

        if (! in_array($runtime, self::RUNTIMES, true)) {
            throw $fields->refusal('runtime', 'it is not a supported runtime');
        }

        if ($timeout < 1 || $timeout > self::LONGEST_TIMEOUT_SECONDS) {
            $longest = self::LONGEST_TIMEOUT_SECONDS;

            throw $fields->refusal('timeoutSeconds', "it is not between 1 and {$longest} seconds");
        }

        return new self(
            ModuleKeys::operation($fields, 'key'),
            $fields->matching('path', '~^scripts(/(?!\.\.?(/|$))[A-Za-z0-9._-]+)+$~', 'a file in the scripts folder'),
            $runtime,
            $timeout,
        );
    }
}
