<?php

declare(strict_types=1);

namespace Domain\Documents\Resolvers;

use App\Resolvers\Contracts\SubjectResolver;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use Domain\Documents\Models\TextUpload;
use Domain\Documents\Models\TextUploadChunk;
use Domain\Documents\Resolvers\Generated\TextUploadChunkResolverMakers;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The TextUploadChunk records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in TextUploadChunkResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements SubjectResolver<TextUploadChunk>
 *
 * @method static TextUploadChunkResolver<TextUploadChunk> & RecordResolver<TextUploadChunk> oneById(string $id)
 * @method static TextUploadChunkResolver<Option<TextUploadChunk>> & OptionResolver<TextUploadChunk> optionalById(string $id)
 * @method static TextUploadChunkResolver<Collection<int, TextUploadChunk>> & CollectionResolver<TextUploadChunk> manyById(string ...$ids)
 * @method static TextUploadChunkResolver<LengthAwarePaginator<int, TextUploadChunk>> & PaginatorResolver<TextUploadChunk> pageById(RecordPage $page, string ...$ids)
 * @method static TextUploadChunkResolver<string> bodyFor(TextUpload $upload)
 * @method static TextUploadChunkResolver<Option<string>> storedTextAt(string $uploadId, int $position)
 */
class TextUploadChunkResolver extends ModelResolver implements SubjectResolver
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
    protected static function scopeBodyFor(TextUpload $upload): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readBodyFor($query, $upload));
    }

    /**
     * @param  JournalBuilder<TextUploadChunk>  $query
     */
    private static function readBodyFor(JournalBuilder $query, TextUpload $upload): string
    {
        return self::joinedChunks($query, $upload);
    }

    /**
     * The text stored at this position of the upload, if a chunk is there.
     *
     * @return TextUploadChunkResolver<Option<string>>
     */
    protected static function scopeStoredTextAt(string $uploadId, int $position): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readStoredTextAt($query, $uploadId, $position));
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
