<?php

declare(strict_types=1);

namespace Domain\Toolkits\Archives;

use App\Engine\Http\Contracts\DnsHostResolver;
use App\Engine\Http\Contracts\PrivateHttpClient;
use App\Engine\Http\Exceptions\PublicAddressRefused;
use App\Engine\Http\PublicLink;
use App\Engine\Options\Some;
use Domain\Toolkits\Exceptions\ArchiveRefused;
use GuzzleHttp\Exception\TransferException;
use GuzzleHttp\Psr7\UriResolver;
use GuzzleHttp\Psr7\Utils;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;

/**
 * Downloads a file from a link a user gave: over https, from a public address only, through at most three redirects
 * that are checked the same way, and no more bytes than a release needs.
 */
final readonly class PublicFileDownloader
{
    /**
     * The redirects limit.
     */
    private const int REDIRECTS_LIMIT = 3;

    /**
     * The seconds limit.
     */
    private const int SECONDS_LIMIT = 600;

    /**
     * The bytes limit.
     */
    private const int BYTES_LIMIT = 500_000_000;

    public function __construct(
        private PrivateHttpClient $http,
        private Filesystem $files,
        private DnsHostResolver $hosts,
    ) {}

    /**
     * Writes the file of the link to the path, and checks that its bytes have the digest.
     *
     * @param  string  $url
     * @param  string  $sha256
     * @param  string  $path
     *
     * @throws ArchiveRefused
     */
    public function fetch(string $url, string $sha256, string $path): void
    {
        $this->files->ensureDirectoryExists(dirname($path));

        $response = $this->follow($url, $path);

        $this->assertArrived($response, $sha256, $path);
    }

    /**
     * The answer at the end of the address's redirects, each checked as the address itself is.
     *
     * @param  string  $url
     * @param  string  $path
     * @return Response
     *
     * @throws ArchiveRefused
     */
    private function follow(string $url, string $path): Response
    {
        $current = $url;

        for ($redirects = 0; $redirects <= self::REDIRECTS_LIMIT; $redirects++) {
            $response = $this->get($current, $path);

            if (! $response->redirect()) {
                return $response;
            }

            $location = Utils::uriFor($response->header('Location'));
            $current = (string) UriResolver::resolve(Utils::uriFor($current), $location);
        }

        throw ArchiveRefused::unreachable();
    }

    /**
     * The answer of one address, its bytes written to the path.
     *
     * @param  string  $url
     * @param  string  $path
     * @return Response
     *
     * @throws ArchiveRefused
     */
    private function get(string $url, string $path): Response
    {
        try {
            $link = PublicLink::of($url, $this->hosts);
        } catch (PublicAddressRefused $refused) {
            throw ArchiveRefused::notPublic($refused);
        }

        try {
            return $this->http->toPublicLink($link)
                ->timeout(self::SECONDS_LIMIT)
                ->withOptions(['progress' => self::assertWithinLimit(...)])
                ->sink($path)
                ->get($link->url);
        } catch (ConnectionException $failed) {
            throw self::refusalOf($failed);
        }
    }

    /**
     * Ends a transfer whose file is, or turns out to be, larger than the limit.
     *
     * @param  int  $size  the size the site gives, 0 when it gives none
     * @param  int  $received
     *
     * @throws ArchiveRefused
     */
    private static function assertWithinLimit(int $size, int $received): void
    {
        if (max($size, $received) > self::BYTES_LIMIT) {
            throw ArchiveRefused::tooLarge();
        }
    }

    /**
     * The refusal that ended the transfer, which the client wraps twice, or that the link gives no file.
     */
    private static function refusalOf(ConnectionException $failed): ArchiveRefused
    {
        $transfer = $failed->getPrevious();

        if ($transfer instanceof TransferException && $transfer->getPrevious() instanceof ArchiveRefused) {
            return $transfer->getPrevious();
        }

        return ArchiveRefused::unreachable(new Some($failed));
    }

    /**
     * Refuses an answer that is no file, is too large, or has other bytes than the digest says; the caller removes what
     * was written.
     *
     * @param  Response  $response
     * @param  string  $sha256
     * @param  string  $path
     *
     * @throws ArchiveRefused
     */
    private function assertArrived(Response $response, string $sha256, string $path): void
    {
        if (! $response->successful()) {
            throw ArchiveRefused::unreachable();
        }

        if ($this->files->size($path) > self::BYTES_LIMIT) {
            throw ArchiveRefused::tooLarge();
        }

        $found = (string) $this->files->hash($path, 'sha256');

        if ($found !== $sha256) {
            throw ArchiveRefused::digest($found, $sha256);
        }
    }
}
