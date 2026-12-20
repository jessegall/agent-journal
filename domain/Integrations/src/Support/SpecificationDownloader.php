<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Http\Contracts\PrivateHttpClient;
use App\Engine\Http\Exceptions\PublicAddressRefused;
use App\Engine\Http\ResponseSizeLimit;
use Domain\Integrations\Exceptions\SpecificationRefused;
use GuzzleHttp\Exception\TransferException;
use Illuminate\Http\Client\ConnectionException;

/**
 * Reads the text of a spec from its public https address.
 */
final readonly class SpecificationDownloader
{
    /**
     * The most bytes a spec may have.
     */
    private const int BYTE_LIMIT = 20_971_520;

    /**
     * The most seconds it takes to read one.
     */
    private const int SECONDS_LIMIT = 30;

    /**
     * The types a spec is written in.
     */
    private const array ACCEPTED_TYPES = ['application/json', 'application/yaml;q=0.9', '*/*;q=0.5'];

    public function __construct(private PrivateHttpClient $http) {}

    /**
     * The text at the address.
     *
     * @param  string  $url
     * @return string
     *
     * @throws PublicAddressRefused
     * @throws SpecificationRefused
     */
    public function textAt(string $url): string
    {
        $limit = new ResponseSizeLimit(self::BYTE_LIMIT);

        try {
            $response = $this->http->toPublicUrl($url, $limit, self::SECONDS_LIMIT)
                ->withHeaders([
                    'Accept' => implode(', ', self::ACCEPTED_TYPES),
                    'Accept-Encoding' => 'identity',
                ])
                ->withOptions(['decode_content' => false])
                ->get($url);
        } catch (ConnectionException|TransferException $failed) {
            throw_if($limit->wasExceeded(), SpecificationRefused::tooLarge());

            throw SpecificationRefused::unreachable($failed);
        }

        if (! $response->ok() || $response->toPsrResponse()->hasHeader('Content-Encoding')) {
            throw SpecificationRefused::unreachable();
        }

        return $response->body();
    }
}
