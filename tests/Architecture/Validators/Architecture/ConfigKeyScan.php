<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Architecture;

use Illuminate\Contracts\Config\Repository;
use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The configuration keys a file names in a #[Config('...')] attribute or a config('...') read, each once.
 *
 * @extends CodeValidator<string>
 */
final readonly class ConfigKeyScan extends CodeValidator
{
    private const string NAMED_KEY = '/(?:#\[Config\(|\bconfig\()\s*\'([a-z_][a-z0-9_\-]*(?:\.[a-z0-9_\-]+)*)\'/';

    // ----------[ Rule ]----------

    #[Override]
    public function key(): string
    {
        return 'config-keys-1';
    }

    #[Override]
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
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            public function test_every_named_config_key_exists(): void
            {
                $config = $this->app->make(Repository::class);
                $folders = [base_path('app'), ...DomainFileReader::domainCode()];
                $missing = [];

                foreach (CodeValidatorRegistry::findingsInFolders(ConfigKeyScan::class, $folders) as $path => $keys) {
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
