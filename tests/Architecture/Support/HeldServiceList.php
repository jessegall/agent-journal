<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use Closure;
use Symfony\Component\Yaml\Yaml;

/**
 * What only an update that holds requests can replace, as the last version that was sent out had it: a line with the
 * digest of each definition and file before its name, and after it `holds: <reason>` when it may differ.
 */
final readonly class HeldServiceList
{
    /**
     * The path of the list from the project.
     */
    public const string PATH = 'tests/Architecture/sent-held-services.txt';

    /**
     * The services of the compose file that no second copy of can run.
     */
    public const array SERVICES = ['postgres', 'redis', 'agent-docker'];

    /**
     * The files those services read.
     */
    public const array FILES = [
        '.docker/agent/dockerd.sh',
        '.docker/agent/subuid',
        '.docker/agent/subgid',
        'installer/helm/journal/files/lib/agents-network.sh',
    ];

    /**
     * @param  array<string, string>  $digests  by the name of the service or file
     * @param  list<string>  $excused  the names that may differ
     */
    private function __construct(private array $digests, private array $excused) {}

    /**
     * The list the text holds.
     */
    public static function fromText(string $text): self
    {
        $digests = [];
        $excused = [];

        foreach (array_filter(explode("\n", $text)) as $line) {
            [$digest, $name, $reason] = explode(' ', $line, 3) + [2 => ''];

            $digests[$name] = $digest;

            if (str_starts_with($reason, 'holds: ')) {
                $excused[] = $name;
            }
        }

        return new self($digests, $excused);
    }

    /**
     * The digest of each held service of the compose file and of each held file.
     *
     * @param  string  $compose  the text of the compose file
     * @param  Closure(string): string  $read  gives the text of the file at a path from the project
     * @return array<string, string>
     */
    public static function digestsOf(string $compose, Closure $read): array
    {
        $services = Yaml::parse($compose, Yaml::PARSE_CUSTOM_TAGS)['services'];
        $digests = [];

        foreach (self::SERVICES as $service) {
            $digests[$service] = sha1(json_encode(self::sorted($services[$service]), JSON_THROW_ON_ERROR));
        }

        foreach (self::FILES as $file) {
            $digests[$file] = sha1($read($file));
        }

        return $digests;
    }

    /**
     * The list as its file holds it, with no reasons.
     *
     * @param  array<string, string>  $digests  by the name of the service or file
     */
    public static function textOf(array $digests): string
    {
        $lines = array_map(
            static fn (string $digest, string $name): string => "{$digest} {$name}\n",
            $digests,
            array_keys($digests),
        );

        return implode('', $lines);
    }

    /**
     * The names that differ from the sent version and have no reason.
     *
     * @param  array<string, string>  $digests  by the name of the service or file
     * @return list<string>
     */
    public function faultsOf(array $digests): array
    {
        $differing = array_keys(array_diff_assoc($digests, $this->digests));

        return array_values(array_diff($differing, $this->excused));
    }

    /**
     * The value with the keys of every map in it in order, so only a change of what is defined changes its digest.
     */
    private static function sorted(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        if (! array_is_list($value)) {
            ksort($value);
        }

        return array_map(self::sorted(...), $value);
    }
}
