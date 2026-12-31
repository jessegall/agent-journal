<?php

declare(strict_types=1);

namespace Domain\Machines\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Machines\Contracts\FolderConnections;
use Domain\Machines\Data\ServiceStateData;
use Domain\Machines\Dto\ProgramAnswer;
use Domain\Machines\Dto\SignedText;
use Illuminate\Container\Attributes\Config;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Log;
use Override;
use SensitiveParameter;
use Throwable;

/**
 * The connection service, as PHP asks it.
 */
final readonly class ConnectionService implements FolderConnections
{
    private const int SECONDS_LIMIT = 10;

    /**
     * What the service answers while nobody it could ask is connected.
     */
    private const int NOT_CONNECTED = 503;

    /**
     * A program takes its time to travel and to be checked on the machine.
     */
    private const int PROGRAM_SECONDS_LIMIT = 90;

    public function __construct(
        private Factory $http,
        private ConnectionSecrets $secrets,
        #[Config('journal.connection_service.address')]
        private string $address,
    ) {}

    /**
     * Gives the service all it has to know. A service that holds a newer state keeps it.
     *
     * @param  ServiceStateData  $state
     *
     * @throws ConnectionException
     * @throws RequestException
     */
    public function tell(ServiceStateData $state): void
    {
        $response = $this->request()->put('/state', $state->toArray());

        if ($response->status() !== 409) {
            $response->throw();
        }
    }

    /**
     * Passes the signed yes on to the machine. One that is not connected gets it when it says it has none.
     *
     * @param  string  $machineId
     * @param  SignedText  $yes
     *
     * @throws ConnectionException
     */
    public function passYes(string $machineId, SignedText $yes): void
    {
        $this->request()->withBody($yes->body(), 'application/octet-stream')->put("/machines/{$machineId}/yes");
    }

    /**
     * Passes a newer program on to the machine; none when it is not connected.
     *
     * @param  string  $machineId
     * @param  string  $body
     * @return Option<ProgramAnswer>
     *
     * @throws ConnectionException
     * @throws RequestException
     */
    public function passProgram(string $machineId, string $body): Option
    {
        $response = $this->request()
            ->timeout(self::PROGRAM_SECONDS_LIMIT)
            ->withBody($body, 'application/octet-stream')
            ->put("/machines/{$machineId}/program");

        if ($response->status() === 503) {
            return new None();
        }

        $response->throw();

        return new Some(new ProgramAnswer((int) $response->json('status'), (string) $response->json('reason')));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function expectFolder(string $folderId, #[SensitiveParameter] string $key): bool
    {
        try {
            return $this->request()->put("/folders/{$folderId}", ['key' => hash('sha256', $key)])->successful();
        } catch (ConnectionException $failure) {
            $this->warnUnreachable($failure);

            return false;
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function askFolder(string $folderId, array $question): Option
    {
        try {
            $response = $this->request()->post("/folders/{$folderId}/ask", $question);
        } catch (ConnectionException $failure) {
            $this->warnUnreachable($failure);

            return new None();
        }

        if ($response->status() === self::NOT_CONNECTED) {
            return new None();
        }

        return new Some($response->throw()->body());
    }

    /**
     * Writes a warning that the service did not answer.
     */
    private function warnUnreachable(ConnectionException $failure): void
    {
        Log::warning('The connection service did not answer.', ['detail' => $failure->getMessage()]);
    }

    /**
     * A request with the secret, sent once more with what the file holds then when the service refuses it.
     */
    private function request(): PendingRequest
    {
        return $this->http->baseUrl($this->address)
            ->timeout(self::SECONDS_LIMIT)
            ->withToken($this->secrets->forService()->getOrElse(''))
            ->retry(2, 0, $this->renewsRefusedSecret(...), false);
    }

    /**
     * Whether the service refused the secret, which is then read again for one more try.
     */
    private function renewsRefusedSecret(Throwable $failure, PendingRequest $request): bool
    {
        if (! $failure instanceof RequestException || $failure->response->status() !== 401) {
            return false;
        }

        $request->withToken($this->secrets->forService()->getOrElse(''));

        return true;
    }
}
