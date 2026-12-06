<?php

declare(strict_types=1);

namespace Domain\Documents\Support;

use App\Bus\Contracts\CommandTransaction;
use App\Projects\Dtos\ProjectOwner;
use App\Sessions\Contracts\SessionProvenance;
use App\Support\Resolver\Attributes\Locked;
use Carbon\CarbonImmutable;
use Domain\Documents\Enums\UploadType;
use Domain\Documents\Exceptions\DocumentBodyMissing;
use Domain\Documents\Exceptions\UploadLimitReached;
use Domain\Documents\Models\TextUpload;
use Domain\Documents\Models\TextUploadChunk;
use Domain\Documents\Resolvers\TextUploadChunkResolver;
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

        #[Locked]
        private TextUploadResolver $upload,

        // ----------[ Dependencies ]----------

        private SessionProvenance $provenance,
        private CommandTransaction $transaction,
        private DatabaseManager $database,

    ) {}

    public function begin(UploadType $type, int $bytes, string $digest, ProjectOwner $owner): string
    {
        if ($this->upload->countActive()->resolve() >= self::ACTIVE_UPLOADS) {
            throw UploadLimitReached::forSession();
        }

        $upload = TextUpload::create($type, $bytes, $digest, $owner);
        $this->provenance->record($upload);

        return $upload->id;
    }

    public function append(string $uploadId, int $index, string $text, string $digest): void
    {
        $upload = $this->upload->unexpiredWithId($uploadId)->one()->resolve();

        $storedText = TextUploadChunkResolver::storedTextAt($upload->id, $index)->resolve();

        if ($upload->hasReceivedChunk($index, $text, $digest, $storedText)) {
            return;
        }

        TextUploadChunk::create($upload, $index, $text);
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

    public function seal(string $uploadId): void
    {
        $textUpload = $this->upload->unexpiredWithId($uploadId)->one()->resolve();
        $body = TextUploadChunkResolver::bodyFor($textUpload)->resolve();
        $textUpload->seal($body);
    }

    public function discard(string $uploadId): void
    {
        $textUpload = $this->upload->unexpiredWithId($uploadId)->one()->resolve();
        $textUpload->delete();
    }

    public function consume(string $uploadId, UploadType $type): string
    {
        $this->transaction->assertRunning($this->database->connection());

        $textUpload = $this->upload->unexpiredWithId($uploadId)->one()->resolve();

        $body = TextUploadChunkResolver::bodyFor($textUpload)->resolve();

        return $textUpload->consume($type, $body);
    }

    /**
     * The text of a document, report or edit: the body given inline, or the sealed upload it names, consumed.
     *
     * @throws DocumentBodyMissing
     */
    public function bodyOf(string|null $body, string|null $uploadId, UploadType $type): string
    {
        if ($body !== null && $uploadId === null) {
            return $body;
        }

        if ($body === null && $uploadId !== null) {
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
}
