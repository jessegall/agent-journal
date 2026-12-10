<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use Illuminate\Contracts\Config\Repository;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Deprecated\Support\ScanCache\DomainFileReader;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

/**
 * The configuration keys a file names in a #[Config('...')] attribute or a config('...') read, each once.
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class ConfigKeyScan extends ArchitectureValidator
{
    private const string NAMED_KEY = '/(?:#\[Config\(|\bconfig\()\s*\'([a-z_][a-z0-9_\-]*(?:\.[a-z0-9_\-]+)*)\'/';

    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'config-keys-1';
    }

    public function collect(ParsedFile $file): array
    {
        self::regexMatchAll(self::NAMED_KEY, $file->code, $found);

        return array_values(array_unique($found[1]));
    }

    // ----------[ Tests ]----------

    /**
     * Every configuration key the code names exists: each #[Config('...')] attribute and each config('...') read under
     * app and the domains names a key the loaded configuration holds, so a key moved or misspelt fails here, not at boot.
     */
    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase
        {
            public function test_every_named_config_key_exists(): void
            {
                $config = $this->app->make(Repository::class);
                $folders = [base_path('app'), ...DomainFileReader::domainCode()];
                $missing = [];

                foreach (ArchitectureTester::findingsInFolders(ConfigKeyScan::class, $folders) as $path => $keys) {
                    foreach ($keys as $key) {
                        if (! $config->has($key)) {
                            $missing[] = substr($path, strlen(base_path()) + 1).": {$key}";
                        }
                    }
                }

                sort($missing);

                $this->assertNoResults($missing);
            }
        };
    }
}
