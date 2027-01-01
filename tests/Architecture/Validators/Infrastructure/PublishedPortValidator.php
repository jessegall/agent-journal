<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Infrastructure;

use Override;
use Symfony\Component\Yaml\Tag\TaggedValue;
use Symfony\Component\Yaml\Yaml;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Every port Docker opens for the journal is on loopback, 127.0.0.1 or ::1. Only the two doors on the home network get
 * an address of the machine, from a script that asks scripts/lib/docker-doors.sh first: an older OrbStack sends what
 * comes in there back to the same port. Each fault is "<path from the project>:<fault>".
 *
 * @extends CodeValidator<string>
 */
final readonly class PublishedPortValidator extends CodeValidator
{
    private const string LOOPBACK = '127.0.0.1:';

    /**
     * The other loopback address, which a door that answers on both names opens too.
     */
    private const string LOOPBACK_SIX = '[::1]:';

    /**
     * What else a service may open a port on: a door after the check, and the front door of a server on every address.
     */
    private const array CHOSEN_ADDRESSES = [
        'machine-connect' => '${MACHINE_CONNECT_IPV4:-127.0.0.1}:',
        'network-door' => '${NETWORK_ADDRESS_IPV4:-127.0.0.1}:',
        'web' => '${APP_BIND:-127.0.0.1}:',
    ];

    /**
     * A journal that serves its own domain answers everybody there, on every address and never on one alone.
     */
    private const array DOMAIN_PORTS = ["compose.domain.yaml\tweb\t80:80", "compose.domain.yaml\tweb\t443:443"];

    /**
     * What gives a door its address, which only a script that asks first may do.
     */
    private const array DOOR_ADDRESSES = ['MACHINE_CONNECT_IPV4=', 'NETWORK_ADDRESS_IPV4='];

    private const string DOOR_CHECK = 'print_door_answer';

    private const array FRONT_DOOR_SETTINGS = ['set_setting APP_BIND 127.0.0.1', 'set_setting APP_BIND 0.0.0.0'];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'published-port:1';
    }

    /**
     * @return non-empty-list<string>
     */
    #[Override]
    public function fileNames(): array
    {
        return ['compose*.yaml', '*.sh'];
    }

    /**
     * @return list<string>
     */
    #[Override]
    public function paths(): array
    {
        return [
            base_path('.docker'),
            base_path('app'),
            base_path('domain'),
            base_path('installer'),
            base_path('scripts'),
            base_path('tests/Hooks'),
            base_path('tests/bin'),
            base_path('compose.domain.yaml'),
            base_path('compose.override.yaml'),
            base_path('compose.yaml'),
            base_path('install.sh'),
            base_path('update.sh'),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $path = substr($file->path, strlen(base_path()) + 1);
        $isScript = str_ends_with($path, '.sh');
        $faults = $isScript ? self::faultsOfScript($file->code) : self::faultsOfCompose($path, $file->code);

        return array_map(static fn (string $fault): string => "{$path}:{$fault}", $faults);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Publish a port on 127.0.0.1. A door on the home network gets its address only after print_door_answer.';
    }

    /**
     * The ports of the services that are open on another address than the one each service is allowed.
     *
     * @param  string  $path
     * @param  string  $code
     * @return list<string>
     */
    private static function faultsOfCompose(string $path, string $code): array
    {
        /**
         * @var array{services?: array<string, array{
         *     ports?: TaggedValue|list<int|string|array<string, int|string>>,
         * }>} $compose
         */
        $compose = Yaml::parse($code, Yaml::PARSE_CUSTOM_TAGS);
        $faults = [];

        foreach ($compose['services'] ?? [] as $service => $settings) {
            $ports = $settings['ports'] ?? [];

            foreach ($ports instanceof TaggedValue ? (array) $ports->getValue() : $ports as $port) {
                $written = self::shortFormOf($port);

                if (! self::isAllowed($path, $service, $written)) {
                    $faults[] = "{$service} opens {$written}";
                }
            }
        }

        return $faults;
    }

    /**
     * A port as Compose writes it on one line, also when it was written as a list of fields.
     *
     * @param  int|string|array<string, int|string>  $port
     * @return string
     */
    private static function shortFormOf(int|string|array $port): string
    {
        if (! is_array($port)) {
            return (string) $port;
        }

        return implode(':', [$port['host_ip'] ?? '', $port['published'] ?? '', $port['target'] ?? '']);
    }

    /**
     * Whether the service may open the port there.
     */
    private static function isAllowed(string $path, string $service, string $port): bool
    {
        $chosen = self::CHOSEN_ADDRESSES[$service] ?? self::LOOPBACK;

        return str_starts_with($port, self::LOOPBACK)
            || str_starts_with($port, self::LOOPBACK_SIX)
            || str_starts_with($port, $chosen)
            || in_array("{$path}\t{$service}\t{$port}", self::DOMAIN_PORTS, true);
    }

    /**
     * The lines of a script that open a port elsewhere, or give a door an address nobody asked Docker about.
     *
     * @param  string  $code
     * @return list<string>
     */
    private static function faultsOfScript(string $code): array
    {
        $asksFirst = str_contains($code, self::DOOR_CHECK);
        $faults = [];

        foreach (explode("\n", $code) as $index => $line) {
            $number = $index + 1;

            if (self::opensElsewhere($line)) {
                $faults[] = "line {$number}: opens a port on another address than 127.0.0.1";
            }

            if (! $asksFirst && array_any(self::DOOR_ADDRESSES, str_contains($line, ?))) {
                $faults[] = "line {$number}: gives a door its address without print_door_answer";
            }
        }

        return $faults;
    }

    /**
     * Whether the line has Docker open a port, or lets the front door open one, on one address of the machine.
     */
    private static function opensElsewhere(string $line): bool
    {
        $command = trim($line);

        if (str_starts_with($command, '#')) {
            return false;
        }

        if (str_starts_with($command, 'set_setting APP_BIND')) {
            return ! in_array($command, self::FRONT_DOOR_SETTINGS, true);
        }

        $plain = str_replace(['"', "'", '='], ['', '', ' '], $command);
        $isRun = str_contains($plain, 'docker run');

        if (str_contains($plain, '--publish')) {
            return ! str_contains($plain, '--publish '.self::LOOPBACK);
        }

        return $isRun && str_contains($plain, ' -p ') && ! str_contains($plain, ' -p '.self::LOOPBACK);
    }

    // ----------[ Tests ]----------

    /**
     * {@inheritDoc}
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
                $compose = 'tests/Fixtures/PublishedPort/compose.yaml';
                $script = 'tests/Fixtures/PublishedPort/bad.sh';

                return [
                    new FixtureCase(
                        'a port without an address, on one of the machine or on that of a door is caught',
                        [$compose],
                        [
                            "{$compose}:web opens 80:80",
                            "{$compose}:queue opens 192.168.1.20:54719:54719",
                            "{$compose}:redis opens \${MACHINE_CONNECT_IPV4:-127.0.0.1}:6379:6379",
                            "{$compose}:reverb opens 0.0.0.0:8080:80",
                            "{$compose}:demos opens [::]:54721:54721",
                        ],
                    ),
                    new FixtureCase(
                        'a script that opens a port or a door by itself is caught',
                        [$script],
                        [
                            "{$script}:line 5: opens a port on another address than 127.0.0.1",
                            "{$script}:line 6: opens a port on another address than 127.0.0.1",
                            "{$script}:line 7: opens a port on another address than 127.0.0.1",
                            "{$script}:line 8: gives a door its address without print_door_answer",
                        ],
                    ),
                    new FixtureCase(
                        'loopback and a door that asked first pass',
                        ['tests/Fixtures/PublishedPort/good.sh'],
                        [],
                    ),
                ];
            }
        };
    }
}
