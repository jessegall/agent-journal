<?php

declare(strict_types=1);

namespace Domain\Documents\Models;

use App\Mcp\Concerns\Linkable;
use App\Models\Support\Accessor;
use App\Models\Support\JournalModel;
use App\Records\RecordMetadata;
use Carbon\CarbonImmutable;
use Domain\Documents\Resources\TextUploadChunkResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property string $upload_id
 * @property int $position
 * @property string $encoded_text
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read RecordMetadata $record_metadata
 * @property-read string $text
 * @property-read TextUpload $upload
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
final class TextUploadChunk extends JournalModel
{
    use Linkable;

    // ----------[ Constructors ]----------

    public static function create(TextUpload $upload, int $position, string $text): void
    {
        $textUploadChunk = new self();
        $textUploadChunk->upload_id = $upload->id;
        $textUploadChunk->position = $position;
        $textUploadChunk->encoded_text = base64_encode($text);
        $textUploadChunk->save();
    }

    // ----------[ Getters ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): TextUploadChunkResource
    {
        return TextUploadChunkResource::from($this);
    }

    // ----------[ Accessors ]----------

    /**
     * @return Attribute<string, never>
     */
    protected function text(): Attribute
    {
        return Accessor::get(fn () => base64_decode($this->encoded_text));
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<TextUpload, $this>
     */
    public function upload(): BelongsTo
    {
        return $this->belongsTo(TextUpload::class, 'upload_id');
    }

    // ----------[ Scopes ]----------

    /**
     * The upload's chunks.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofUpload(Builder $query, string $uploadId): void
    {
        $query->where('upload_id', $uploadId);
    }

    /**
     * The chunk at that position.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function atPosition(Builder $query, int $position): void
    {
        $query->where('position', $position);
    }

    /**
     * The chunks in the order of their position.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function inPositionOrder(Builder $query): void
    {
        $query->orderBy('position');
    }
}
