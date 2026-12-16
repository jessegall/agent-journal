<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Infrastructure;

use Override;
use Symfony\Component\Yaml\Yaml;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Only the credential service holds GitHub credentials: no other service of a compose file reads its settings file, is
 * given the credentials key, or mounts the sealed credentials' volume. The app containers may mount the service's
 * socket, and nothing more of it. Each fault is "service<TAB>what it holds".
 *
 * @extends CodeValidator<string>
 */
final readonly class ComposeCredentialValidator extends CodeValidator
{
    /**
     * The credential service.
     */
    private const string CREDENTIAL_SERVICE = 'credentials';

    /**
     * What only the credential service may hold: its settings file, its key and its volume.
     */
    private const array CREDENTIAL_HOLDINGS = [
        '.credentials.env',
        'INTEGRATION_CREDENTIALS_KEY',
        'credentials-data:',
    ];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'compose-credentials:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fileNames(): array
    {
        return [
            'compose*.yaml',
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function paths(): array
    {
        return [
            base_path('compose.yaml'),
            base_path('compose.override.yaml'),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        /** @var array{services: array<string, array<string, mixed>>} $compose */
        $compose = Yaml::parse($file->code, Yaml::PARSE_CUSTOM_TAGS);
        $others = array_diff_key($compose['services'], [self::CREDENTIAL_SERVICE => true]);
        $leaks = array_filter($others, self::holdsCredentials(...));

        $fault = "\tholds what only the credential service may hold";

        return array_map(fn (string $service) => $service.$fault, array_keys($leaks));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Give the key, the settings file and the sealed volume of the credentials to its service alone.';
    }

    /**
     * @param  array<string, mixed>  $service
     * @return bool
     */
    private static function holdsCredentials(array $service): bool
    {
        $declaration = (string) json_encode($service);

        return array_any(self::CREDENTIAL_HOLDINGS, fn (string $holding) => str_contains($declaration, $holding));
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say: none written yet.
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new FixtureCase('a service given the key file or the volume is caught', ['tests/Fixtures/Architecture/Compose/credentials-leak.yaml'], [
                        'queue	holds what only the credential service may hold',
                        'worker	holds what only the credential service may hold',
                    ]),
                ];
            }
        };
    }
}
