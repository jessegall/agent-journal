<?php

declare(strict_types=1);

namespace Domain\Documents\Resolvers;

use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use Domain\Documents\Models\TextUpload;
use Domain\Documents\Models\TextUploadChunk;
use Domain\Documents\Resolvers\Generated\TextUploadChunkResolverMakers;
use PhpOption\Option;

/**
 * The TextUploadChunk records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in TextUploadChunkResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<TextUploadChunk>
 */
class TextUploadChunkResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use TextUploadChunkResolverMakers<T>
     */
    use TextUploadChunkResolverMakers;

    /**
     * The upload's text so far, its received chunks joined in order.
     *
     * @return TextUploadChunkResolver<string>
     */
    public static function bodyOf(TextUpload $upload): self
    {
        return new self(static fn (JournalBuilder $query) => self::readBodyOf($query, $upload));
    }

    /**
     * @param  JournalBuilder<TextUploadChunk>  $query
     */
    private static function readBodyOf(JournalBuilder $query, TextUpload $upload): string
    {
        return self::joinedChunks($query, $upload);
    }

    /**
     * The text stored at this position of the upload, if a chunk is there.
     *
     * @return TextUploadChunkResolver<Option<string>>
     */
    public static function storedTextAt(string $uploadId, int $position): self
    {
        return new self(static fn (JournalBuilder $query) => self::readStoredTextAt($query, $uploadId, $position));
    }

    /**
     * @param  JournalBuilder<TextUploadChunk>  $query
     * @return Option<string>
     */
    private static function readStoredTextAt(JournalBuilder $query, string $uploadId, int $position): Option
    {
        return $query->ofUpload($uploadId)->atPosition($position)->option()->map(self::textOf(...));
    }

    /**
     * @param  JournalBuilder<TextUploadChunk>  $query
     */
    private static function joinedChunks(JournalBuilder $query, TextUpload $upload): string
    {
        $body = '';
        $chunks = $query->ofUpload($upload->id)->inPositionOrder()->limit($upload->next_index);

        foreach ($chunks->cursor() as $chunk) {
            $body .= $chunk->text;
        }

        return $body;
    }

    private static function textOf(TextUploadChunk $chunk): string
    {
        return $chunk->text;
    }
}
