<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Http\Contracts\PrivateHttpClient;
use App\Engine\Http\Exceptions\PublicAddressRefused;
use App\Engine\Http\ResponseSizeLimit;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Integrations\Dto\FoundIcon;
use Domain\Integrations\Enums\ImageType;
use GuzzleHttp\Exception\TransferException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Psr\Log\LoggerInterface;

/**
 * Finds the icon of a service on its site: the one its page names, and otherwise the one at the usual address.
 */
final readonly class ServiceIconFinder
{
    /**
     * The most bytes an icon may have.
     */
    private const int BYTE_LIMIT = 262_144;

    /**
     * The most bytes a page may have, as the pages of large services are.
     */
    private const int PAGE_BYTE_LIMIT = 2_097_152;

    /**
     * The most seconds it takes to read one.
     */
    private const int SECONDS_LIMIT = 5;

    /**
     * How often an address may send on to another one.
     */
    private const int REDIRECT_LIMIT = 3;

    /**
     * The most icons of one page that are tried.
     */
    private const int ICONS_OF_PAGE_LIMIT = 4;

    public function __construct(private PrivateHttpClient $http, private LoggerInterface $log) {}

    /**
     * The icon of the service at the host; none when no site of it shows an image.
     *
     * @param  string  $host
     * @return Option<FoundIcon>
     */
    public function find(string $host): Option
    {
        foreach (ServiceSites::of($host) as $site) {
            foreach ($this->addressesOn($site) as $address) {
                $content = $this->read($address)->map(static fn (Response $response): string => $response->body());

                foreach ($content->flatMap(ImageType::ofContent(...)) as $type) {
                    return new Some(FoundIcon::ofImage($host, $type, $content->get()));
                }
            }
        }

        return new None();
    }

    /**
     * Where the site keeps its icon: the ones its page names, the largest first, and the usual addresses.
     *
     * @param  string  $site
     * @return list<string>
     */
    private function addressesOn(string $site): array
    {
        $root = "https://{$site}";

        $named = $this->read($root, self::PAGE_BYTE_LIMIT)
            ->map(static fn (Response $page): array => IconLinkReader::of($page->body(), $root))
            ->getOrElse([]);

        $tried = array_slice($named, 0, self::ICONS_OF_PAGE_LIMIT);

        return array_values(array_unique([...$tried, "{$root}/apple-touch-icon.png", "{$root}/favicon.ico"]));
    }

    /**
     * What stands at the public address, also when it sends on to another public one; none when nothing does.
     *
     * @param  string  $address
     * @param  int  $bytes  the most it may have
     * @param  int  $redirects  how often it was sent on already
     * @return Option<Response>
     */
    private function read(string $address, int $bytes = self::BYTE_LIMIT, int $redirects = 0): Option
    {
        $limit = new ResponseSizeLimit($bytes);

        try {
            $response = $this->http->toPublicUrl($address, $limit, self::SECONDS_LIMIT)->get($address);
        } catch (ConnectionException|PublicAddressRefused|TransferException $failure) {
            $this->log->info('No icon was read.', [
                'address' => $address,
                'reason' => $failure->getMessage(),
            ]);

            return new None();
        }

        if ($response->redirect() && $redirects < self::REDIRECT_LIMIT) {
            return IconLinkReader::absolute($response->header('Location'), $address)
                ->flatMap(fn (string $next): Option => $this->read($next, $bytes, $redirects + 1));
        }

        return Option::when($response->ok(), $response);
    }
}
