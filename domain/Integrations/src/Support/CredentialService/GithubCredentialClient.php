<?php

declare(strict_types=1);

namespace Domain\Integrations\Support\CredentialService;

use App\Deprecated\Actors\ActorReference;
use Domain\Integrations\Contracts\GithubCredentialClient as GithubCredentialClientContract;
use Domain\Integrations\Data\GithubRepository;
use Domain\Integrations\Data\GithubRepositoryPage;
use Domain\Integrations\Data\HeldCredentialData;
use Domain\Integrations\Data\SealedGithubLoginData;
use Domain\Integrations\Enums\CredentialServiceOperation;
use Domain\Integrations\Enums\CredentialServiceRefusal;
use Domain\Integrations\Enums\GitBodyEncoding;
use Domain\Integrations\Enums\GithubTokenUse;
use Illuminate\Container\Attributes\Config;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use SensitiveParameter;

/**
 * The app's side of the credential service: each operation is one request on the service's Unix socket, and a refusal
 * comes back as its fixed code, never as upstream text.
 *
 * @deprecated
 */
final readonly class GithubCredentialClient implements GithubCredentialClientContract
{
    /**
     * How long a GitHub read through the service may take, the Git reads' own limit included.
     */
    private const int SECOND_LIMIT = 620;

    public function __construct(
        private Factory $http,
        #[Config('journal.integrations.credential_service.socket')]
        private string $socket,
    ) {}

    public function seal(#[SensitiveParameter] string $token, ActorReference $owner): SealedGithubLoginData
    {
        $sent = [
            'token' => $token,
            'owner' => $owner->text(),
        ];

        $operation = CredentialServiceOperation::Seal;
        $response = $this->send($this->service(), $operation, $sent, GithubTokenUse::Given, '');

        return SealedGithubLoginData::from($response->json());
    }

    public function erase(HeldCredentialData $credential): void
    {
        $sent = $credential->toArray();
        $operation = CredentialServiceOperation::Erase;
        $this->send($this->service(), $operation, $sent, GithubTokenUse::Kept, $credential->reference);
    }

    public function repositories(HeldCredentialData $credential, int $page, int $perPage): GithubRepositoryPage
    {
        $sent = (clone $credential)->additional([
            'page' => $page,
            'perPage' => $perPage,
        ])->toArray();

        $operation = CredentialServiceOperation::Repositories;
        $reference = $credential->reference;
        $response = $this->send($this->service(), $operation, $sent, GithubTokenUse::Kept, $reference);

        return GithubRepositoryPage::from($response->json());
    }

    public function verifyRepository(HeldCredentialData $credential, string $fullName): GithubRepository
    {
        $sent = (clone $credential)->additional([
            'fullName' => $fullName,
        ])->toArray();

        $operation = CredentialServiceOperation::VerifyRepository;
        $reference = $credential->reference;
        $response = $this->send($this->service(), $operation, $sent, GithubTokenUse::Kept, $reference);

        return GithubRepository::from($response->json());
    }

    public function advertisement(HeldCredentialData $credential, string $fullName): Response
    {
        $sent = (clone $credential)->additional([
            'fullName' => $fullName,
        ])->toArray();

        $operation = CredentialServiceOperation::Advertisement;

        return $this->send($this->streamed(), $operation, $sent, GithubTokenUse::Kept, $credential->reference);
    }

    public function uploadPack(
        HeldCredentialData $credential,
        string $fullName,
        string $body,
        GitBodyEncoding $encoding,
    ): Response {
        $sent = (clone $credential)->additional([
            'fullName' => $fullName,
            'body' => base64_encode($body),
            'encoding' => $encoding->value,
        ])->toArray();

        $operation = CredentialServiceOperation::UploadPack;

        return $this->send($this->streamed(), $operation, $sent, GithubTokenUse::Kept, $credential->reference);
    }

    /**
     * @param  array<string, mixed>  $sent
     */
    private function send(
        PendingRequest $request,
        CredentialServiceOperation $operation,
        #[SensitiveParameter]
        array $sent,
        GithubTokenUse $use,
        string $reference,
    ): Response {
        try {
            $response = $request->post($operation->path(), $sent);
        } catch (ConnectionException $unreached) {
            throw $use->unchecked($unreached);
        }

        return $this->checkedResponse($response, $use, $reference);
    }

    private function checkedResponse(Response $response, GithubTokenUse $use, string $reference): Response
    {
        $refusal = CredentialServiceRefusal::tryFrom((string) $response->header(CredentialServiceRefusal::HEADER));

        if ($refusal !== null) {
            throw $refusal->exception($use, $reference);
        }

        if (! $response->successful()) {
            throw $use->unchecked();
        }

        return $response;
    }

    private function service(): PendingRequest
    {
        return $this->http->baseUrl('http://credentials')
            ->acceptJson()
            ->timeout(self::SECOND_LIMIT)
            ->withOptions(['curl' => [CURLOPT_UNIX_SOCKET_PATH => $this->socket]]);
    }

    /**
     * A request whose answer, a Git read, is passed on as it streams in.
     */
    private function streamed(): PendingRequest
    {
        return $this->service()->withOptions(['stream' => true]);
    }
}
