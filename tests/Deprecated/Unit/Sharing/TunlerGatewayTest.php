<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Sharing;

use App\Deprecated\Sharing\Exceptions\GatewayOpenFailed;
use App\Deprecated\Sharing\Support\Gateways\ChallengeProbe;
use App\Deprecated\Sharing\Support\Gateways\Data\GatewayConfigurationPin;
use App\Deprecated\Sharing\Support\Gateways\GatewayConfiguration;
use App\Deprecated\Sharing\Support\Gateways\GatewayEndpoint;
use App\Deprecated\Sharing\Support\Gateways\GatewayOperation;
use App\Deprecated\Sharing\Support\Gateways\TunlerGateway;
use App\Deprecated\Sharing\Support\PublicHostValidator;
use Illuminate\Http\Client\Factory as HttpClient;
use Illuminate\Http\Client\Request;
use Illuminate\Process\Factory as Processes;
use Tests\Deprecated\Commands\Sharing\SharingTestCase;

/**
 * The Tunler gateway against fixture outputs of the tunler program, with no real account: the setup check names each
 * missing piece, opening accepts only the configured HTTPS origin from the start's own line, and the probe accepts
 * only its own challenge without a redirect.
 */
final class TunlerGatewayTest extends SharingTestCase
{
    private const string ORIGIN = 'https://docs.example.test';

    private string $folder;

    private Processes $processes;

    private HttpClient $http;

    protected function setUp(): void
    {
        parent::setUp();

        $this->folder = sys_get_temp_dir().'/tunler-'.bin2hex(random_bytes(4));
        mkdir($this->folder.'/config', 0700, true);
        file_put_contents($this->folder.'/tunler', "#!/bin/sh\n");
        chmod($this->folder.'/tunler', 0755);

        config([
            'journal.sharing.tunler.binary' => $this->folder.'/tunler',
            'journal.sharing.tunler.config_dir' => $this->folder.'/config',
            'journal.sharing.tunnels_dir' => $this->folder,
            'journal.sharing.tunler.subdomain' => 'docs',
            'journal.sharing.rate_limit_store' => 'array',
        ]);

        $this->processes = new Processes();
        $this->app->instance(Processes::class, $this->processes);
        $this->http = new HttpClient();
        $this->app->instance(HttpClient::class, $this->http);

        $this->app->instance(PublicHostValidator::class, new class extends PublicHostValidator
        {
            public function isPublic(string $host): bool
            {
                return $host === 'docs.example.test';
            }
        });
    }

    public function test_the_setup_validation_names_each_missing_excerpt_and_passes_when_all_are_there(): void
    {
        $this->processes->fake(
            [
                '*version*' => 'tunler 1.4.0',
                '*status*' => '{"logged_in": true, "auth_ok": true, "host": "example.test"}',
            ],
        );

        $this->assertTrue($this->gateway()->setupValidation($this->configuration())->isComplete());

        $this->processes->fake(
            ['*version*' => 'tunler 1.3.9', '*status*' => '{"logged_in": false, "host": "other.test"}'],
        );

        config(['journal.sharing.tunler.subdomain' => null]);

        $this->assertSame([
            TunlerGateway::NO_SUBDOMAIN,
            TunlerGateway::otherVersion('1.4.0'),
            TunlerGateway::NOT_LOGGED_IN,
            TunlerGateway::otherHost('example.test'),
        ], $this->gateway()->setupValidation($this->configuration())->problems);

        config(['journal.sharing.tunler.binary' => $this->folder.'/missing']);

        $this->assertSame(
            [TunlerGateway::NOT_INSTALLED],
            $this->gateway()->setupValidation($this->configuration())->problems,
        );
    }

    public function test_opening_accepts_the_configured_origin_from_the_start_line(): void
    {
        $this->processes->fake(
            [
                '*--domain=docs*' => $this->processes->describe()->output('connecting')->output(
                    'tunnel up: '.self::ORIGIN.' -> localhost:8090',
                )->iterations(2),
            ],
        );

        $endpoint = $this->gateway()->open($this->operation());

        $this->assertSame([self::ORIGIN, 'run-1:1'], [$endpoint->publicOrigin, $endpoint->processReference]);

        $this->processes->assertRan(
            fn ($process) => str_contains(implode(' ', (array) $process->command), '8090 --domain=docs --inspect=0'),
        );
    }

    public function test_opening_refuses_another_host_and_plain_http(): void
    {
        foreach ([
            'https://evil.example.test',
            'http://docs.example.test',
            'https://docs.example.test:8443',
        ] as $address) {
            $this->processes->fake(
                [
                    '*--domain=docs*' => $this->processes->describe()->output(
                        "tunnel up: {$address} -> localhost:8090",
                    )->iterations(1),
                ],
            );

            $this->assertThrows(
                fn () => $this->gateway()->open($this->operation()),
                GatewayOpenFailed::class,
                GatewayOpenFailed::unexpectedAddress('tunler')->getMessage(),
            );
        }
    }

    public function test_the_probe_accepts_its_challenge_and_refuses_a_redirect(): void
    {
        $endpoint = new GatewayEndpoint('run-1', 1, self::ORIGIN, 'run-1:1');
        $this->http->fake(fn (Request $request) => $this->http->response((string) basename($request->url())));

        $this->assertTrue($this->gateway()->health($endpoint)->isHealthy());

        $this->http = new HttpClient();
        $this->http->fake(fn () => $this->http->response('', 302, ['Location' => 'https://elsewhere.test/']));
        $this->app->instance(HttpClient::class, $this->http);

        $this->assertSame([ChallengeProbe::REDIRECTED], $this->gateway()->health($endpoint)->problems);

        $this->assertFalse(
            $this->gateway()->health(
                new GatewayEndpoint('run-1', 1, 'http://docs.example.test', 'run-1:1'),
            )->isHealthy(),
        );
    }

    private function gateway(): TunlerGateway
    {
        return $this->app->make(TunlerGateway::class);
    }

    private function configuration(): GatewayConfiguration
    {
        return new GatewayConfiguration(
            'configuration-1',
            1,
            new GatewayConfigurationPin('tunler', '1.4.0', 'example.test', self::ORIGIN, 8090, []),
        );
    }

    private function operation(): GatewayOperation
    {
        return new GatewayOperation('operation-1', 'run-1', 1, 'lease', time() + 90, $this->configuration());
    }
}
