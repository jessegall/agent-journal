<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Http\BoundedStream;
use Domain\Integrations\Enums\GitService;
use Domain\Integrations\Http\Requests\RelayGitRequest;
use GuzzleHttp\Psr7\Stream;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;

/**
 * What Git asks of the server of its repository: the list of branches, or an exchange of packs.
 */
final readonly class GitExchange
{
    /**
     * The most bytes Git may send in one request, as the front door and PHP allow too.
     */
    public const int UPLOAD_LIMIT = 1024 ** 3;

    public function __construct(
        private RelayGitRequest $request,
        private GitService $service,
    ) {}

    /**
     * Sends the list request or the pack to the repository.
     */
    public function send(PendingRequest $client): Response
    {
        $repository = $this->request->remote();

        if ($this->request->isDiscovery()) {
            return $client->get("{$repository}/".RelayGitRequest::DISCOVERY, ['service' => $this->service->value]);
        }

        return $this->sendPack($client, "{$repository}/{$this->service->value}");
    }

    /**
     * Whether the response holds what Git asked for: a list of branches says so in its type, unlike a page of a website.
     */
    public function isAnsweredWith(string $contentType): bool
    {
        return ! $this->request->isDiscovery() || $contentType === $this->service->listType();
    }

    /**
     * Sends what Git fetches or pushes. Its bytes go on as they are read, and stop at the limit.
     */
    private function sendPack(PendingRequest $client, string $address): Response
    {
        $body = new BoundedStream(new Stream($this->request->getContent(true)), self::UPLOAD_LIMIT);

        $contentType = (string) $this->request->header('Content-Type');

        return $client->withBody($body, $contentType)->post($address);
    }
}
