<?php

declare(strict_types=1);

namespace Domain\Integrations\RemoteMcp;

use App\Engine\Http\Contracts\PrivateHttpClient;
use App\Engine\Http\ResponseSizeLimit;
use Domain\Integrations\Exceptions\RemoteServerTimedOut;
use Illuminate\Http\Client\PendingRequest;
use Laravel\Mcp\Client\Transport\HttpTransport;
use Override;

/**
 * Carries the messages of a remote server over requests that go to its one checked public address, and stops them all at
 * one end time.
 */
final class PinnedTransport extends HttpTransport
{
    /**
     * The most bytes one answer may have.
     */
    private const int BYTE_LIMIT = 4_194_304;

    /**
     * @param  string  $url
     * @param  PrivateHttpClient  $http
     * @param  float  $endsAt  the time in seconds at which every request has to be done
     */
    public function __construct(
        string $url,
        private readonly PrivateHttpClient $http,
        private readonly float $endsAt,
    ) {
        parent::__construct($url);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function request(array $headers = []): PendingRequest
    {
        $secondsLeft = (int) floor($this->endsAt - microtime(true));

        if ($secondsLeft < 1) {
            throw RemoteServerTimedOut::beforeRequest();
        }

        return $this->http->toPublicUrl($this->url, new ResponseSizeLimit(self::BYTE_LIMIT), $secondsLeft)
            ->withHeaders($this->headers($headers))
            ->withMiddleware(new EndlessStreamMiddleware());
    }
}
