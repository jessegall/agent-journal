<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Support;

use App\Engine\Data\CommandData;
use App\Engine\Data\JournalData;
use App\Engine\Files\FileSizeLimit;
use App\Engine\Http\Contracts\PrivateHttpClient;
use App\Engine\Http\Exceptions\PublicAddressRefused;
use App\Engine\Http\ResponseSizeLimit;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Core\Inboxes\Contracts\UploadContract;
use Domain\JournalLinks\Data\Contract\AcceptRequestData;
use Domain\JournalLinks\Data\Contract\AcceptResponseData;
use Domain\JournalLinks\Data\Contract\ExchangeData;
use Domain\JournalLinks\Data\Contract\PreviewRequestData;
use Domain\JournalLinks\Data\Contract\PreviewResponseData;
use Domain\JournalLinks\Dto\LinkFile;
use Domain\JournalLinks\Enums\ExchangeFailure;
use Domain\JournalLinks\Enums\JoinRefusal;
use Domain\JournalLinks\Models\JournalLink;
use GuzzleHttp\Exception\TransferException;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Validation\ValidationException;
use SensitiveParameter;
use Symfony\Component\HttpFoundation;

/**
 * Sends requests to another journal, over https and on the public internet alone, and trusts nothing it answers.
 */
#[Scoped]
final readonly class JournalLinkClient
{
    /**
     * The most bytes of an answer.
     */
    private const int BYTE_LIMIT = 4_194_304;

    /**
     * The seconds the other journal gets to answer.
     */
    private const int SECONDS = 8;

    /**
     * The seconds one file gets to cross.
     */
    private const int FILE_SECONDS = 40;

    public function __construct(
        private PrivateHttpClient $http,
        private UrlGenerator $urls,
        private Filesystem $files,
    ) {}

    /**
     * Sends the journal at the address the request to let this one in; gives why not when it does not.
     */
    public function accept(string $address, AcceptRequestData $question): AcceptResponseData|JoinRefusal
    {
        return $this->postInvite($address, 'journal-invites.accept', $question, AcceptResponseData::class);
    }

    /**
     * Reads from the journal at the address which chat an invite of it opens; gives why not when it opens none.
     */
    public function preview(string $address, PreviewRequestData $question): PreviewResponseData|JoinRefusal
    {
        return $this->postInvite($address, 'journal-invites.preview', $question, PreviewResponseData::class);
    }

    /**
     * Sends the host of a link what this journal has, and gives what the host has.
     */
    public function exchange(
        JournalLink $link,
        #[SensitiveParameter]
        string $key,
        ExchangeData $question,
    ): ExchangeData|ExchangeFailure {
        $path = $this->urls->route('journal-links.exchange', ['link' => $link->host_link_id->get()], false);

        try {
            $response = $this->request($link->address->get(), static fn (PendingRequest $request): Response => $request
                ->withToken($key)
                ->post($path, $question->toArray()));
        } catch (PublicAddressRefused) {
            return ExchangeFailure::NotReached;
        }

        return $response->map(self::exchangeResultOf(...))->getOrElse(ExchangeFailure::NotReached);
    }

    /**
     * Gives the host of a link a file of a message it is about to get, and gives whether it took the file.
     */
    public function sendFile(JournalLink $link, #[SensitiveParameter] string $key, UploadContract $file): bool
    {
        $path = $this->urls->route('journal-links.files.store', ['link' => $link->host_link_id->get()], false);

        foreach ($file->openStored() as $stream) {
            return $this->carry($link, self::BYTE_LIMIT, static fn (PendingRequest $request): Response => $request
                ->withToken($key)
                ->attach('file', $stream, $file->id)
                ->post($path, ['id' => $file->id]));
        }

        return false;
    }

    /**
     * Writes a file of the host of a link to the path, and gives whether all of it came.
     */
    public function fetchFile(
        JournalLink $link,
        #[SensitiveParameter]
        string $key,
        LinkFile $file,
        string $path,
    ): bool {
        $parameters = [
            'link' => $link->host_link_id->get(),
            'file' => $file->id,
        ];

        $address = $this->urls->route('journal-links.files.show', $parameters, false);

        $isTaken = $this->carry(
            $link,
            FileSizeLimit::BYTE_LIMIT,
            static fn (PendingRequest $request): Response => $request->withToken($key)->sink($path)->get($address),
        );

        return $isTaken && $this->files->size($path) === $file->size;
    }

    /**
     * Whether the host of a link took part in bringing a file over.
     *
     * @param  JournalLink  $link
     * @param  int  $bytes
     * @param  callable(PendingRequest): Response  $call
     * @return bool
     */
    private function carry(JournalLink $link, int $bytes, callable $call): bool
    {
        $limit = new ResponseSizeLimit($bytes);

        try {
            $request = $this->http->toPublicUrl($link->address->get(), $limit, self::FILE_SECONDS);

            return $call($request->acceptJson())->successful() && ! $limit->wasExceeded();
        } catch (PublicAddressRefused|ConnectionException|RequestException|TransferException) {
            return false;
        }
    }

    /**
     * What the host of a link sent back; one that answers something else than the contract says was not reached.
     */
    private static function exchangeResultOf(Response $response): ExchangeData|ExchangeFailure
    {
        if ($response->status() === HttpFoundation\Response::HTTP_GONE) {
            return ExchangeFailure::Ended;
        }

        if ($response->status() !== HttpFoundation\Response::HTTP_OK) {
            return ExchangeFailure::NotReached;
        }

        try {
            return ExchangeData::validateAndCreate(self::valuesOf($response));
        } catch (ValidationException) {
            return ExchangeFailure::NotReached;
        }
    }

    /**
     * What the journal at the address gives for a question about an invite, or why it gives nothing.
     *
     * @template TResponse of JournalData
     *
     * @param  string  $address
     * @param  string  $route
     * @param  CommandData  $question
     * @param  class-string<TResponse>  $class
     * @return TResponse|JoinRefusal
     */
    private function postInvite(
        string $address,
        string $route,
        CommandData $question,
        string $class,
    ): JournalData|JoinRefusal {
        $path = $this->urls->route($route, absolute: false);

        try {
            $response = $this->post($address, $path, $question);
        } catch (PublicAddressRefused) {
            return JoinRefusal::NotPublic;
        }

        return $response->map(self::inviteResultOf(?, $class))->getOrElse(JoinRefusal::NotReached);
    }

    /**
     * What the journal at the address gives for the question; none when it could not be reached.
     *
     * @param  string  $address
     * @param  string  $path
     * @param  CommandData  $question
     * @return Option<Response>
     */
    private function post(string $address, string $path, CommandData $question): Option
    {
        $values = $question->toArray();

        return $this->request(
            $address,
            static fn (PendingRequest $request): Response => $request->post($path, $values),
        );
    }

    /**
     * What the journal at the address answers to the call; none when it could not be reached or answered too much.
     *
     * @param  string  $address
     * @param  callable(PendingRequest): Response  $call
     * @return Option<Response>
     */
    private function request(string $address, callable $call): Option
    {
        $limit = new ResponseSizeLimit(self::BYTE_LIMIT);
        $request = $this->http->toPublicUrl($address, $limit, self::SECONDS)->acceptJson()->asJson();

        try {
            $response = $call($request);
        } catch (ConnectionException|RequestException|TransferException) {
            return None::create();
        }

        return Option::when(! $limit->wasExceeded() && strlen($response->body()) <= self::BYTE_LIMIT, $response);
    }

    /**
     * What the other journal sent back about an invite, as values of the class.
     *
     * @template TResponse of JournalData
     *
     * @param  Response  $response
     * @param  class-string<TResponse>  $class
     * @return TResponse|JoinRefusal
     */
    private static function inviteResultOf(Response $response, string $class): JournalData|JoinRefusal
    {
        return match ($response->status()) {
            HttpFoundation\Response::HTTP_OK, HttpFoundation\Response::HTTP_CREATED => self::given($response, $class),
            HttpFoundation\Response::HTTP_NOT_FOUND => JoinRefusal::NotFound,
            HttpFoundation\Response::HTTP_GONE => self::reasonOf($response),
            HttpFoundation\Response::HTTP_REQUEST_ENTITY_TOO_LARGE,
            HttpFoundation\Response::HTTP_UNPROCESSABLE_ENTITY => JoinRefusal::NotAccepted,
            HttpFoundation\Response::HTTP_UPGRADE_REQUIRED => JoinRefusal::NewerVersion,
            default => JoinRefusal::NotReached,
        };
    }

    /**
     * What the other journal gave; one that answers something else than the contract says is no journal.
     *
     * @template TResponse of JournalData
     *
     * @param  Response  $response
     * @param  class-string<TResponse>  $class
     * @return TResponse|JoinRefusal
     */
    private static function given(Response $response, string $class): JournalData|JoinRefusal
    {
        try {
            return $class::validateAndCreate(self::valuesOf($response));
        } catch (ValidationException) {
            return JoinRefusal::NotReached;
        }
    }

    /**
     * Why the invite is over; not found when the other journal gives a reason this one has no words for.
     */
    private static function reasonOf(Response $response): JoinRefusal
    {
        return Option::fromArraysValue(self::valuesOf($response), 'reason')
            ->filter(is_string(...))
            ->flatMap(static fn (string $reason): Option => Option::fromValue(JoinRefusal::tryFrom($reason)))
            ->filter(static fn (JoinRefusal $why): bool => $why->closesInvite())
            ->getOrElse(JoinRefusal::NotFound);
    }

    /**
     * The values of the answer; none when it holds no JSON.
     *
     * @param  Response  $response
     * @return array<array-key, mixed>
     */
    private static function valuesOf(Response $response): array
    {
        return Option::fromValue($response->json())->filter(is_array(...))->getOrElse([]);
    }
}
