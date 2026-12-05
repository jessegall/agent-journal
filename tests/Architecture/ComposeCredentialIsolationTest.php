<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Illuminate\Support\Facades\File;
use Symfony\Component\Yaml\Yaml;

/**
 * Only the credential service holds GitHub credentials (doc 245): no other service of compose.yaml or
 * compose.override.yaml reads its settings file, is given the credentials key, or mounts the sealed credentials'
 * volume. The app containers may mount the service's socket, and nothing more of it.
 */
final class ComposeCredentialIsolationTest extends TestCase
{
    private const string CREDENTIAL_SERVICE = 'credentials';

    /**
     * What only the credential service may hold: its settings file, its key and its volume.
     */
    private const array CREDENTIAL_HOLDINGS = ['.credentials.env', 'INTEGRATION_CREDENTIALS_KEY', 'credentials-data:'];

    public function test_no_service_but_the_credential_service_holds_the_key_or_the_sealed_credentials(): void
    {
        $installed = $this->services(base_path('compose.yaml'));
        $development = $this->services(base_path('compose.override.yaml'));

        $faults = [...$this->leaksIn($installed), ...$this->leaksIn($development)];

        $this->assertNoResults($faults);
    }

    public function test_a_service_given_the_key_file_or_the_volume_is_caught(): void
    {
        $fixture = $this->services(base_path('tests/Fixtures/Architecture/Compose/credentials-leak.yaml'));

        $this->assertSame(['queue', 'worker'], $this->leaksIn($fixture));
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function services(string $composeFile): array
    {
        /** @var array{services: array<string, array<string, mixed>>} $compose */
        $compose = Yaml::parse(File::get($composeFile), Yaml::PARSE_CUSTOM_TAGS);

        return $compose['services'];
    }

    /**
     * @param  array<string, array<string, mixed>>  $services
     * @return list<string>
     */
    private function leaksIn(array $services): array
    {
        $others = array_diff_key($services, [self::CREDENTIAL_SERVICE => true]);

        return array_keys(array_filter($others, self::holdsCredentials(...)));
    }

    /**
     * @param  array<string, mixed>  $service
     */
    private static function holdsCredentials(array $service): bool
    {
        $declaration = (string) json_encode($service);

        return array_any(self::CREDENTIAL_HOLDINGS, fn (string $holding) => str_contains($declaration, $holding));
    }
}
