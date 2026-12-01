<?php

declare(strict_types=1);

namespace App\Connections\Integrations;

use App\Connections\Exceptions\IntegrationExchangeFailed;
use App\Connections\Integrations\Enums\GitOperation;
use App\Connections\Integrations\Enums\RecipientPurpose;
use GuzzleHttp\Psr7\Utils;
use Illuminate\Http\Client\Response;
use SensitiveParameter;

/**
 * Makes one Git read at the module's approved Git recipient with the account's token, under the module's fixed Git
 * user name, following no redirect and sending only the operation's own headers.
 */
final readonly class GitTransfer
{
    private const int TIMEOUT_SECONDS = 120;

    /**
     * Where the provider's answer is written as it arrives: memory up to a megabyte, a temporary file past it, so a pack
     * is never held whole.
     */
    private const string ANSWER_SINK = 'php://temp/maxmemory:1048576';

    public function __construct(private IntegrationTransport $transport) {}

    public function read(
        IntegrationPolicy $policy,
        string $username,
        string $address,
        GitReadRequest $read,
        #[SensitiveParameter]
        string $token,
    ): Response {
        $git = $policy->recipient(RecipientPurpose::Git, 'git');

        if (! str_starts_with($address, rtrim($git->url(), '/').'/')) {
            throw IntegrationExchangeFailed::unexpectedAnswer('repository address');
        }

        $headers = $read->protocol === '' ? [] : ['Git-Protocol' => $read->protocol];

        $request = $this->transport->pinned($git)
            ->withBasicAuth($username, $token)
            ->withHeaders($headers)
            ->withoutRedirecting()
            ->sink(Utils::tryFopen(self::ANSWER_SINK, 'w+'))
            ->timeout(self::TIMEOUT_SECONDS);

        $response = $read->operation === GitOperation::Discovery
            ? $request->get($address)
            : $request->withBody($read->body, 'application/x-git-upload-pack-request')->post($address);

        if ($response->status() !== 200 || $response->header('Content-Type') !== $read->operation->contentType()) {
            throw IntegrationExchangeFailed::tokenRefused($response->status());
        }

        return $response;
    }
}
