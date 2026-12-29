<?php

declare(strict_types=1);

namespace Domain\Machines\Support;

use App\Engine\Http\ResponseSizeLimit;
use Domain\Machines\Models\Machine;
use Domain\Machines\Models\MachineProgram;
use Generator;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Response;
use UnexpectedValueException;

/**
 * Downloads the exact GitHub release and the public TUF chain used to verify it.
 */
final readonly class ProgramDownload
{
    public const array SYSTEMS = ['mac-arm', 'mac-intel', 'linux-arm', 'linux-intel'];

    public const int PROGRAM_BYTES = 64 * 1024 * 1024;

    public const string FOLDER = '/srv/journal/machine-data/programs';

    private const int MANIFEST_BYTES = 256 * 1024;

    /**
     * The root of the keys the first program brought: every root after it goes along, so none is left out.
     */
    private const int FIRST_ROOT = 16;

    private const string RELEASES = 'https://github.com/jessegall/agent-journal/releases/download';

    private const string TRUST = 'https://tuf-repo-cdn.sigstore.dev';

    public function __construct(private Factory $http, private Filesystem $files) {}

    /**
     * The release number shipped in this journal.
     */
    public function version(): string
    {
        $release = $this->files->json(resource_path('machines/program.json'));
        $version = $release['version'] ?? null;

        if (! is_string($version) || ! preg_match('/\A(?:0|[1-9][0-9]*)\.(?:0|[1-9][0-9]*)\.(?:0|[1-9][0-9]*)\z/', $version)) {
            throw new UnexpectedValueException('The shipped machine program version is invalid.');
        }

        return $version;
    }

    /**
     * Gives one release asset at a time so memory use is bounded by the largest binary.
     *
     * @param  string  $version
     * @return Generator<string, string>
     */
    public function release(string $version): Generator
    {
        $url = self::RELEASES."/program-{$version}";

        yield 'manifest.json' => $this->get("{$url}/manifest.json", self::MANIFEST_BYTES)->throw()->body();
        yield 'seal.json' => $this->get("{$url}/seal.json", self::MANIFEST_BYTES)->throw()->body();

        foreach (self::SYSTEMS as $system) {
            $file = "journal-machine-{$system}";

            yield $file => $this->get("{$url}/{$file}", self::PROGRAM_BYTES)->throw()->body();
        }
    }

    /**
     * Whether the machine runs an older program than the sealed one the journal keeps.
     */
    public function isDueFor(Machine $machine): bool
    {
        $version = $this->version();

        return $machine->needsProgram($version) && MachineProgram::kept($version)->isDefined();
    }

    /**
     * Supplies an untrusted copy of the metadata and the target named by the top-level list.
     *
     * @return Generator<string, string>
     */
    public function trust(): Generator
    {
        $first = self::FIRST_ROOT + 1;

        for ($version = $first; $version < $first + 32; $version++) {
            $name = "{$version}.root.json";
            $url = self::TRUST.'/'.$name;
            $root = $this->get($url, 512_000);

            if ($root->notFound()) {
                break;
            }

            yield "tuf-{$name}" => $root->throw()->body();
        }

        $timestamp = $this->get(self::TRUST.'/timestamp.json', 16_384)->throw();

        yield 'tuf-timestamp.json' => $timestamp->body();

        $number = $this->listedVersion($timestamp, 'snapshot.json');
        $snapshotName = "{$number}.snapshot.json";
        $snapshot = $this->get(self::TRUST.'/'.$snapshotName, 2_000_000)->throw();

        yield "tuf-{$snapshotName}" => $snapshot->body();

        $number = $this->listedVersion($snapshot, 'targets.json');
        $targetsName = "{$number}.targets.json";
        $targets = $this->get(self::TRUST.'/'.$targetsName, 5_000_000)->throw();

        yield "tuf-{$targetsName}" => $targets->body();

        $list = $targets->json('signed.targets');
        $hash = $list['trusted_root.json']['hashes']['sha256'] ?? null;

        if (! is_string($hash) || strlen($hash) !== 64 || ! ctype_xdigit($hash)) {
            throw new UnexpectedValueException('The top-level Sigstore metadata did not name the trusted root.');
        }

        $name = "{$hash}.trusted_root.json";

        yield "tuf-{$name}" => $this->get(self::TRUST.'/targets/'.$name, self::MANIFEST_BYTES)->throw()->body();
    }

    /**
     * The bounded response from a public release or trust metadata URL.
     */
    private function get(string $url, int $limit): Response
    {
        $limit = new ResponseSizeLimit($limit);

        return $this->http->connectTimeout(5)->timeout(45)->withOptions([
            'progress' => $limit,
            'allow_redirects' => [
                'max' => 3,
                'protocols' => ['https'],
            ],
        ])->get($url);
    }

    /**
     * The numbered filename for a metadata role named by its parent.
     */
    private function listedVersion(Response $response, string $file): int
    {
        $meta = $response->json('signed.meta');

        return $this->metadataVersion($meta[$file]['version'] ?? null);
    }

    /**
     * The version of a TUF role in a metadata filename.
     */
    private function metadataVersion(mixed $value): int
    {
        if (! is_int($value) || $value < 1 || $value >= PHP_INT_MAX - 32) {
            throw new UnexpectedValueException('The Sigstore metadata version is invalid.');
        }

        return $value;
    }
}
