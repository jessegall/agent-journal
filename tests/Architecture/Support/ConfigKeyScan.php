<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The configuration keys a file names in a #[Config('...')] attribute or a config('...') read, each once.
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class ConfigKeyScan extends ArchitectureValidator
{
    private const string NAMED_KEY = '/(?:#\[Config\(|\bconfig\()\s*\'([a-z_][a-z0-9_\-]*(?:\.[a-z0-9_\-]+)*)\'/';

    public function key(): string
    {
        return 'config-keys-1';
    }

    public function collect(ParsedFile $file): array
    {
        self::regexMatchAll(self::NAMED_KEY, $file->code, $found);

        return array_values(array_unique($found[1]));
    }
}
