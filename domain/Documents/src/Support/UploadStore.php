<?php

declare(strict_types=1);

namespace Domain\Documents\Support;

use Domain\Documents\Resolvers\LockedUploadResolver;
use Domain\Documents\Exceptions\UploadExpired;
use App\Bus\Contracts\CommandTransaction;
use App\Projects\Dtos\ProjectOwner;
use App\Sessions\Contracts\SessionProvenance;
use App\Support\Resolver\Attributes\Lock;
use Carbon\CarbonImmutable;
use Domain\Documents\Enums\UploadType;
use Domain\Documents\Exceptions\DocumentBodyMissing;
use Domain\Documents\Exceptions\UploadLimitReached;
use Domain\Documents\Models\TextUpload;
use Domain\Documents\Resolvers\TextUploadResolver;
use Illuminate\Database\DatabaseManager;
use Illuminate\Database\Eloquent\Collection;

final readonly class UploadStore
{
    private const int ACTIVE_UPLOADS = 4;

    /**
     * @param  TextUploadResolver<TextUpload>  $upload
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private TextUploadResolver $upload,

        // ----------[ Dependencies ]----------

        private SessionProvenance $provenance,
        private CommandTransaction $transaction,
        private DatabaseManager $database,

    ) {}

    public function begin(UploadType $type, int $bytes, string $digest, ProjectOwner $owner): TextUpload
    {
        if ($this->upload->countActive()->locked()->resolve() >= self::ACTIVE_UPLOADS) {
            throw UploadLimitReached::forSession();
        }

        $upload = TextUpload::create($type, $bytes, $digest, $owner);
        $this->provenance->record($upload);

        return $upload;
    }

    public function append(string $uploadId, int $index, string $text, string $digest): void
    {
        $expired = UploadExpired::forUpload();
        $upload = LockedUploadResolver::withId($uploadId)->resolve()->getOrThrow($expired);

        $storedText = $upload->storedTextAt($index);

        if ($upload->hasReceivedChunk($index, $text, $digest, $storedText)) {
            return;
        }

        $upload->createTextUploadChunk($index, $text);
        $upload->countChunk(strlen($text));
    }

    /**
     * Deletes every upload whose time ran out, a hundred at a time, whoever began it.
     */
    public function pruneExpired(): void
    {
        TextUpload::query()->acrossSessions()
            ->expiredAt(CarbonImmutable::now())
            ->chunkById(100, $this->deleteEach(...));
    }

    public function seal(string $uploadId): TextUpload
    {
        $expired = UploadExpired::forUpload();
        $textUpload = LockedUploadResolver::withId($uploadId)->resolve()->getOrThrow($expired);
        $body = $textUpload->body;
        $textUpload->seal($body);

        return $textUpload;
    }

    public function discard(string $uploadId): void
    {
        $expired = UploadExpired::forUpload();
        $textUpload = LockedUploadResolver::withId($uploadId)->resolve()->getOrThrow($expired);
        $textUpload->delete();
    }

    public function consume(string $uploadId, UploadType $type): string
    {
        $this->transaction->assertRunning($this->database->connection());

        $expired = UploadExpired::forUpload();
        $textUpload = LockedUploadResolver::withId($uploadId)->resolve()->getOrThrow($expired);

        $body = $textUpload->body;

        return $textUpload->consume($type, $body);
    }

    /**
     * The text of a document, report or edit: the body given inline, or the sealed upload it names, consumed.
     *
     * @throws DocumentBodyMissing
     */
    public function bodyOf(string|null $body, string|null $uploadId, UploadType $type): string
    {
        if ($this->usesInlineBody($body, $uploadId)) {
            return $body;
        }

        if ($this->usesStoredUpload($body, $uploadId)) {
            return $this->consume($uploadId, $type);
        }

        throw DocumentBodyMissing::forInput();
    }

    /**
     * @param  Collection<int, TextUpload>  $uploads
     */
    private function deleteEach(Collection $uploads): void
    {
        $uploads->each(fn (TextUpload $upload) => $upload->delete());
    }

    /**
     * @phpstan-assert-if-true !=null $body
     * @phpstan-assert-if-true =null $uploadId
     */
    private function usesInlineBody(string|null $body = null, string|null $uploadId = null): bool
    {
        return $body !== null && $uploadId === null;
    }

    /**
     * @phpstan-assert-if-true =null $body
     * @phpstan-assert-if-true !=null $uploadId
     */
    private function usesStoredUpload(string|null $body = null, string|null $uploadId = null): bool
    {
        return $body === null && $uploadId !== null;
    }
}
