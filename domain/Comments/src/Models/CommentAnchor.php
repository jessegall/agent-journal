<?php

declare(strict_types=1);

namespace Domain\Comments\Models;

use App\Deprecated\Mcp\Concerns\Linkable;
use App\Deprecated\Models\Support\Accessor;
use App\Deprecated\Models\Support\JournalModel;
use App\Deprecated\Records\RecordMetadata;
use Domain\Comments\Data\TextAnchor;
use Domain\Comments\Enums\TextAnchorType;
use Domain\Comments\Exceptions\CommentAnchorCorrupt;
use Domain\Comments\Resources\CommentAnchorResource;
use Domain\Comments\Support\Exceptions\IncompleteTextAnchor;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property string $comment_id
 * @property string $version_id
 * @property string $version_label
 * @property string $anchor_type
 * @property int|null $section_number
 * @property int $first_line
 * @property int $last_line
 * @property string|null $quote
 * @property int|null $start_offset
 * @property int|null $end_offset
 * @property-read TextAnchor $anchor_text
 * @property-read Comment $comment
 * @property-read RecordMetadata $record_metadata
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
final class CommentAnchor extends JournalModel
{
    use Linkable;

    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'section_number' => 'integer',
            'first_line' => 'integer',
            'last_line' => 'integer',
            'start_offset' => 'integer',
            'end_offset' => 'integer',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The place in one version of a record's text that a comment is about.
     */
    public static function create(Comment $comment, TextAnchor $anchor): self
    {
        $record = new self();
        $record->setAnchor($comment, $anchor);

        $record->save();

        return $record;
    }

    // ----------[ Getters ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): CommentAnchorResource
    {
        return CommentAnchorResource::from($this);
    }

    /**
     * The anchor its columns hold.
     *
     * @throws CommentAnchorCorrupt when a column its type needs is empty
     */
    public function text(): TextAnchor
    {
        $type = $this->assertComplete();

        return TextAnchor::restored(
            $this->version_id,
            $this->version_label,
            $type,
            $this->section_number,
            $this->first_line,
            $this->last_line,
            $this->quote,
            $this->start_offset,
            $this->end_offset,
        );
    }

    // ----------[ Accessors ]----------

    /** @return Attribute<TextAnchor, never> */
    protected function anchorText(): Attribute
    {
        return Accessor::get($this->text(...));
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<Comment, $this>
     */
    public function comment(): BelongsTo
    {
        return $this->belongsTo(Comment::class);
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses an anchor with no known type or a column its type needs left empty, as a corrupt comment.
     *
     * @throws CommentAnchorCorrupt
     */
    private function assertComplete(): TextAnchorType
    {
        $type = TextAnchorType::tryFrom($this->anchor_type);

        if ($type === null) {
            throw CommentAnchorCorrupt::for($this->comment_id, IncompleteTextAnchor::withoutType());
        }

        $columns = [];

        if ($type === TextAnchorType::Section) {
            $columns['sectionNumber'] = 'section_number';
        }

        if ($type === TextAnchorType::Quote) {
            $columns = [
                'quote' => 'quote',
                'startOffset' => 'start_offset',
                'endOffset' => 'end_offset',
            ];
        }

        foreach ($columns as $field => $name) {
            if ($this->getAttribute($name) === null) {
                throw CommentAnchorCorrupt::for($this->comment_id, IncompleteTextAnchor::missing($type->value, $field));
            }
        }

        return $type;
    }

    // ----------[ Internals ]----------

    private function setAnchor(Comment $comment, TextAnchor $anchor): void
    {
        $this->comment_id = $comment->id;
        $this->version_id = $anchor->versionId;
        $this->version_label = $anchor->versionLabel;
        $this->anchor_type = $anchor->type->value;
        $this->section_number = $anchor->sectionNumber;
        $this->first_line = $anchor->firstLine;
        $this->last_line = $anchor->lastLine;
        $this->quote = $anchor->quote;
        $this->start_offset = $anchor->startOffset;
        $this->end_offset = $anchor->endOffset;
    }
}
