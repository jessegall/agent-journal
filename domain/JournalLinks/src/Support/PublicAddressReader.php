<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Support;

use Domain\JournalLinks\Enums\TunnelReach;
use GuzzleHttp\Psr7\Utils;
use Illuminate\Contracts\Filesystem\FileNotFoundException;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;

/**
 * Reads what the journal's public address answers: the page of shared records, then what stands behind it.
 */
final readonly class PublicAddressReader
{
    /**
     * The page the front door serves at /view.
     */
    private const string PAGE = '.docker/web/artifact-view.html';

    /**
     * After how many seconds a request counts as not answered.
     */
    private const int SECONDS = 10;

    /**
     * How many random bytes a secret that opens nothing is made of.
     */
    private const int SECRET_BYTES = 32;

    public function __construct(private Factory $http, private Filesystem $files) {}

    /**
     * What a visitor gets at the address, such as https://journal.example.com.
     *
     * @param  string  $address
     * @return TunnelReach
     *
     * @throws FileNotFoundException
     */
    public function read(string $address): TunnelReach
    {
        $address = rtrim($address, '/');

        try {
            $page = $this->request()->get("{$address}/view");

            if (! $page->ok() || ! $this->isShippedPage($page)) {
                return TunnelReach::PageUnreachable;
            }

            return $this->readViewer($address);
        } catch (ConnectionException) {
            return TunnelReach::Unverified;
        }
    }

    /**
     * Whether the answer is the page the journal ships; no more of it is read than shows that.
     *
     * @param  Response  $page
     * @return bool
     *
     * @throws FileNotFoundException
     */
    private function isShippedPage(Response $page): bool
    {
        $shipped = $this->files->get(base_path(self::PAGE));
        $body = $page->toPsrResponse()->getBody();

        return Utils::copyToString($body, strlen($shipped) + 1) === $shipped;
    }

    /**
     * Asks to open a link that does not exist: the viewer answers that it is missing.
     *
     * @param  string  $address
     * @return TunnelReach
     *
     * @throws ConnectionException
     */
    private function readViewer(string $address): TunnelReach
    {
        $secret = rtrim(strtr(base64_encode(random_bytes(self::SECRET_BYTES)), '+/', '-_'), '=');

        $answer = $this->request()
            ->withHeaders([
                'Origin' => $address,
                'Sec-Fetch-Site' => 'same-origin',
                'Sec-Fetch-Mode' => 'same-origin',
                'Sec-Fetch-Dest' => 'empty',
                'Journal-View-Open' => '1',
            ])
            ->post("{$address}/view/open", [
                'secret' => $secret,
                'position' => 1,
            ]);

        // Too many tries is the viewer's own answer too.
        if (in_array($answer->status(), [404, 429], true)) {
            return TunnelReach::Reached;
        }

        return TunnelReach::ViewerUnreachable;
    }

    /**
     * A request that follows nothing and passes the warning page some services show a browser.
     */
    private function request(): PendingRequest
    {
        return $this->http
            ->timeout(self::SECONDS)
            ->connectTimeout(self::SECONDS)
            ->withoutRedirecting()
            ->withOptions([
                'stream' => true,
                'read_timeout' => self::SECONDS,
            ])
            ->withHeaders(['ngrok-skip-browser-warning' => '1']);
    }
}
