<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Support;

use App\Engine\Data\JournalData;
use App\Engine\Http\Contracts\PrivateHttpClient;
use App\Engine\Http\Exceptions\PublicAddressRefused;
use App\Engine\Http\ResponseSizeLimit;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Core\Inboxes\Contracts\UploadContract;
use Domain\JournalLinks\Data\Contract\AcceptAnswerData;
use Domain\JournalLinks\Data\Contract\AcceptRequestData;
use Domain\JournalLinks\Data\Contract\ExchangeData;
use Domain\JournalLinks\Data\Contract\PreviewAnswerData;
use Domain\JournalLinks\Data\Contract\PreviewRequestData;
use Domain\JournalLinks\Dto\LinkFile;
use Domain\JournalLinks\Enums\ExchangeFailure;
use Domain\JournalLinks\Enums\JoinRefusal;
use Domain\JournalLinks\Models\JournalLink;
use GuzzleHttp\Exception\TransferException;
use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Http\Response as Status;
use Illuminate\Validation\ValidationException;
use SensitiveParameter;

/**
 * Asks another journal, over https and on the public internet alone, and trusts nothing it answers.
 */
final readonly class JournalLinkClient
{
    /**
     * The most bytes of an answer.
     */
    private const int BYTES = 4_194_304;

    /**
     * The seconds the other journal gets to answer.
     */
    private const int SECONDS = 8;

    /**
     * The seconds one file gets to cross.
     */
    private const int FILE_SECONDS = 40;

    public function __construct(private PrivateHttpClient $http, private UrlGenerator $urls) {}

    /**
     * Asks the journal at the address to let this one in; gives why not when it does not.
     */
    public function accept(string $address, AcceptRequestData $question): AcceptAnswerData|JoinRefusal
    {
        $path = $this->urls->route('journal-invites.accept', absolute: false);

        try {
            $response = $this->ask($address, static fn (PendingRequest $request): Response => $request->post(
                $path,
                $question->toArray(),
            ));
        } catch (PublicAddressRefused) {
            return JoinRefusal::NotPublic;
        }

        return $response
            ->map(static fn (Response $given) => self::inviteAnswerOf($given, AcceptAnswerData::class))
            ->getOrElse(JoinRefusal::NotReached);
    }

    /**
     * Asks the journal at the address which chat an invite of it opens; gives why not when it opens none.
     */
    public function preview(string $address, PreviewRequestData $question): PreviewAnswerData|JoinRefusal
    {
        $path = $this->urls->route('journal-invites.preview', absolute: false);

        try {
            $response = $this->ask($address, static fn (PendingRequest $request): Response => $request->post(
                $path,
                $question->toArray(),
            ));
        } catch (PublicAddressRefused) {
            return JoinRefusal::NotPublic;
        }

        return $response
            ->map(static fn (Response $given) => self::inviteAnswerOf($given, PreviewAnswerData::class))
            ->getOrElse(JoinRefusal::NotReached);
    }

    /**
     * Tells the host of a link what this journal has, and gives what the host has.
     */
    public function exchange(
        JournalLink $link,
        #[SensitiveParameter]
        string $key,
        ExchangeData $question,
    ): ExchangeData|ExchangeFailure {
        $path = $this->urls->route('journal-links.exchange', ['link' => $link->host_link_id->get()], false);

        try {
            $response = $this->ask($link->address->get(), static fn (PendingRequest $request): Response => $request
                ->withToken($key)
                ->post($path, $question->toArray()));
        } catch (PublicAddressRefused) {
            return ExchangeFailure::NotReached;
        }

        return $response->map(self::exchangeAnswerOf(...))->getOrElse(ExchangeFailure::NotReached);
    }

    /**
     * Gives the host of a link a file of a message it is about to hear of; says whether it took the file.
     */
    public function sendFile(JournalLink $link, #[SensitiveParameter] string $key, UploadContract $file): bool
    {
        $path = $this->urls->route('journal-links.files.store', ['link' => $link->host_link_id->get()], false);

        foreach ($file->openStored() as $stream) {
            return $this->carry($link, self::BYTES, static fn (PendingRequest $request): Response => $request
                ->withToken($key)
                ->attach('file', $stream, $file->id)
                ->post($path, ['id' => $file->id]));
        }

        return false;
    }

    /**
     * Writes a file of the host of a link to the path; says whether all of it came.
     */
    public function fetchFile(
        JournalLink $link,
        #[SensitiveParameter]
        string $key,
        LinkFile $file,
        string $path,
    ): bool {
        $address = $this->urls->route(
            'journal-links.files.show',
            ['link' => $link->host_link_id->get(), 'file' => $file->id],
            false,
        );

        $isTaken = $this->carry($link, LinkFile::MOST_BYTES, static fn (PendingRequest $request): Response => $request
            ->withToken($key)
            ->sink($path)
            ->get($address));

        clearstatcache(true, $path);

        return $isTaken && filesize($path) === $file->size;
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
     * What the host of a link said; one that answers something else than the contract says was not reached.
     */
    private static function exchangeAnswerOf(Response $response): ExchangeData|ExchangeFailure
    {
        if ($response->status() === Status::HTTP_GONE) {
            return ExchangeFailure::Ended;
        }

        if ($response->status() !== Status::HTTP_OK) {
            return ExchangeFailure::NotReached;
        }

        try {
            return ExchangeData::validateAndCreate(self::valuesOf($response));
        } catch (ValidationException) {
            return ExchangeFailure::NotReached;
        }
    }

    /**
     * What the journal at the address answers to the call; none when it could not be reached or answered too much.
     *
     * @param  string  $address
     * @param  callable(PendingRequest): Response  $call
     * @return Option<Response>
     */
    private function ask(string $address, callable $call): Option
    {
        $limit = new ResponseSizeLimit(self::BYTES);
        $request = $this->http->toPublicUrl($address, $limit, self::SECONDS)->acceptJson()->asJson();

        try {
            $response = $call($request);
        } catch (ConnectionException|RequestException|TransferException) {
            return None::create();
        }

        return Option::when(! $limit->wasExceeded() && strlen($response->body()) <= self::BYTES, $response);
    }

    /**
     * What the other journal said about an invite, as values of the class.
     *
     * @template TAnswer of JournalData
     *
     * @param  Response  $response
     * @param  class-string<TAnswer>  $answer
     * @return TAnswer|JoinRefusal
     */
    private static function inviteAnswerOf(Response $response, string $answer): JournalData|JoinRefusal
    {
        return match ($response->status()) {
            Status::HTTP_OK, Status::HTTP_CREATED => self::given($response, $answer),
            Status::HTTP_NOT_FOUND => JoinRefusal::NotFound,
            Status::HTTP_GONE => self::reasonOf($response),
            Status::HTTP_REQUEST_ENTITY_TOO_LARGE, Status::HTTP_UNPROCESSABLE_ENTITY => JoinRefusal::NotAccepted,
            Status::HTTP_UPGRADE_REQUIRED => JoinRefusal::NewerVersion,
            default => JoinRefusal::NotReached,
        };
    }

    /**
     * What the other journal gave; one that answers something else than the contract says is no journal.
     *
     * @template TAnswer of JournalData
     *
     * @param  Response  $response
     * @param  class-string<TAnswer>  $answer
     * @return TAnswer|JoinRefusal
     */
    private static function given(Response $response, string $answer): JournalData|JoinRefusal
    {
        try {
            return $answer::validateAndCreate(self::valuesOf($response));
        } catch (ValidationException) {
            return JoinRefusal::NotReached;
        }
    }

    /**
     * Why the invite is over; not found when the other journal gives a reason this one does not know.
     */
    private static function reasonOf(Response $response): JoinRefusal
    {
        $reason = self::valuesOf($response)['reason'] ?? '';
        $reasons = [JoinRefusal::Used, JoinRefusal::Withdrawn, JoinRefusal::Expired];
        $why = is_string($reason) ? JoinRefusal::tryFrom($reason) : null;

        return in_array($why, $reasons, true) ? $why : JoinRefusal::NotFound;
    }

    /**
     * The values of the answer; none when it holds no JSON.
     *
     * @param  Response  $response
     * @return array<array-key, mixed>
     */
    private static function valuesOf(Response $response): array
    {
        $values = $response->json();

        return is_array($values) ? $values : [];
    }
}
