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

    /**
     * The keys the files name that the config does not hold, each with its file.
     *
     * @param  array<string, list<string>>  $facts
     * @return list<string>
     */
    public static function unknownIn(array $facts, Repository $config): array
    {
        $missing = [];

        foreach ($facts as $path => $keys) {
            foreach ($keys as $key) {
                if (! $config->has($key)) {
                    $missing[] = CodeValidatorRegistry::relativePathOf($path).": {$key}";
                }
            }
        }

        sort($missing);

        return $missing;
    }

    // ----------[ Tests ]----------

    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            public function test_every_named_config_key_exists(): void
            {
                $config = $this->app->make(Repository::class);

                $folders = [base_path('app'), ...DomainFileReader::domainCode()];

                $found = CodeValidatorRegistry::findingsInFolders(ConfigKeyScan::class, $folders);

                $this->assertNoResults(ConfigKeyScan::unknownIn($found, $config));
            }
        };
    }
}
