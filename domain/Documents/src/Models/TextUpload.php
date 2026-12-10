<?php

declare(strict_types=1);

namespace Domain\Documents\Models;

use App\Mcp\Concerns\Linkable;
use App\Models\Support\Accessor;
use App\Models\Support\Attributes\ResolverNarrowing;
use App\Models\Support\Contracts\Prunable;
use App\Models\Support\Contracts\RootModel;
use App\Models\Support\JournalModel;
use App\Models\Support\Project\ProjectMembership;
use App\Projects\Contracts\ProjectOwned;
use App\Projects\Dtos\ProjectOwner;
use App\Projects\Models\Project;
use App\Records\RecordMetadata;
use Carbon\CarbonImmutable;
use Domain\Documents\Enums\UploadLimit;
use Domain\Documents\Enums\UploadType;
use Domain\Documents\Events\TextUploadChunkCounted;
use Domain\Documents\Events\TextUploadConsumed;
use Domain\Documents\Events\TextUploadSealed;
use Domain\Documents\Exceptions\UploadChunkConflict;
use Domain\Documents\Exceptions\UploadExpired;
use Domain\Documents\Exceptions\UploadIncomplete;
use Domain\Documents\Exceptions\UploadInvalid;
use Domain\Documents\Models\Concerns\Api\TextUploadRelationApi;
use Domain\Documents\Policies\UploadPolicy;
use Domain\Documents\Resources\TextUploadResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Prunable as PrunesEachRecord;
use Illuminate\Database\Eloquent\Relations\HasMany;
use PhpOption\Option;

/**
 * @property string $id
 * @property string $project_id
 * @property UploadType $type
 * @property int $bytes
 * @property string $digest
 * @property int $received_bytes
 * @property int $next_index
 * @property CarbonImmutable $expires_at
 * @property CarbonImmutable|null $sealed_at
 * @property CarbonImmutable|null $consumed_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read string $body
 * @property-read Collection<int, TextUploadChunk> $chunks
 * @property-read int|null $chunks_count
 * @property-read Project $project
 * @property-read RecordMetadata $record_metadata
 *
 * @mixin \Eloquent
 */
#[UsePolicy(UploadPolicy::class)]
final class TextUpload extends JournalModel implements ProjectOwned, Prunable, RootModel
{
    use Linkable;
    use ProjectMembership;
    use PrunesEachRecord;
    use TextUploadRelationApi;

    public const string SESSION_SCOPE = 'upload_session';

    protected $attributes = [
        'received_bytes' => 0,
        'next_index' => 0,
    ];

    protected function casts(): array
    {
        return [
            'type' => UploadType::class,
            'sealed_at' => 'immutable_datetime',
            'consumed_at' => 'immutable_datetime',
            'expires_at' => 'immutable_datetime',
        ];
    }

    // ----------[ Constructors ]----------

    public static function create(UploadType $type, int $bytes, string $digest, ProjectOwner $owner): self
    {
        self::assertDeclarationValid($bytes, $digest);

        $textUpload = new self();
        $textUpload->setDeclaration($type, $bytes, $digest, $owner);
        $textUpload->saveAndAssert();

        return $textUpload;
    }

    // ----------[ Mutations ]----------

    /**
     * Whether the chunk at this position was already received with this text; a chunk that does not fit next, or
     * repeats a position with other text, is refused.
     *
     * @param  Option<string>  $storedText  the text already stored at the position, if any
     *
     * @throws UploadInvalid
     * @throws UploadChunkConflict
     */
    public function hasReceivedChunk(int $position, string $text, string $digest, Option $storedText): bool
    {
        self::assertChunkValid($text, $digest);

        if ($this->isStoredPosition($position)) {
            $this->assertSameChunk($storedText, $text);

            return true;
        }

        $this->assertNextChunk($position, strlen($text));

        return false;
    }

    /**
     * Counts the chunk just stored as received.
     */
    public function countChunk(int $bytes): void
    {
        $this->received_bytes += $bytes;
        $this->next_index++;
        $this->saveAndAssert();
        $this->raise(new TextUploadChunkCounted($this->id));
    }

    /**
     * The complete upload is sealed so nothing more is added; sealing it again changes nothing.
     *
     * @param  string  $body  the text received so far
     */
    public function seal(string $body): void
    {
        if ($this->sealed_at !== null) {
            return;
        }

        $this->assertComplete($body);

        $this->sealed_at = CarbonImmutable::now();
        $this->saveAndAssert();
        $this->raise(new TextUploadSealed($this->id));
    }

    /**
     * The upload is used once as the type given, and its text is handed back.
     *
     * @param  string  $body  the upload's whole text
     */
    public function consume(UploadType $type, string $body): string
    {
        $this->assertConsumableAs($type);

        $this->consumed_at = CarbonImmutable::now();
        $this->saveAndAssert();
        $this->raise(new TextUploadConsumed($this->id));

        return $body;
    }

    /**
     * The text of the chunk at this position, none before it arrived.
     *
     * @return Option<string>
     */
    public function storedTextAt(int $position): Option
    {
        return Option::fromValue($this->chunks()->atPosition($position)->first())->map(static fn (TextUploadChunk $chunk) => $chunk->text);
    }

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): TextUploadResource
    {
        return TextUploadResource::from($this);
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the upload is sealed and not yet expired, so its text may be read.
     */
    public function isReadable(): bool
    {
        return $this->sealed_at !== null && $this->expires_at->isFuture();
    }

    // ----------[ Accessors ]----------

    /**
     * The whole text received so far, its chunks joined in order.
     *
     * @return Attribute<string, never>
     */
    protected function body(): Attribute
    {
        return Accessor::get(function () {
            $body = '';

            foreach ($this->chunks()->inPositionOrder()->limit($this->next_index)->cursor() as $chunk) {
                $body .= $chunk->text;
            }

            return $body;
        });
    }

    // ----------[ Relations ]----------

    /**
     * @return HasMany<TextUploadChunk, $this>
     */
    public function chunks(): HasMany
    {
        return $this->hasMany(TextUploadChunk::class, 'upload_id');
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a declared size outside the limit, or a digest that is not one.
     *
     * @throws UploadInvalid
     */
    private static function assertDeclarationValid(int $bytes, string $digest): void
    {
        if (self::hasInvalidUploadMetadata($bytes, $digest)) {
            throw UploadInvalid::forDeclaration();
        }
    }

    /**
     * Refuses a chunk that is empty, too large, not UTF-8, or does not match its digest.
     *
     * @throws UploadInvalid
     */
    private static function assertChunkValid(string $text, string $digest): void
    {
        $bytes = strlen($text);

        if (self::hasInvalidChunk($bytes, $text, $digest)) {
            throw UploadInvalid::forChunk();
        }
    }

    /**
     * Refuses a chunk sent again at a position that holds another text, or none.
     *
     * @param  Option<string>  $storedText
     *
     * @throws UploadChunkConflict
     */
    private function assertSameChunk(Option $storedText, string $text): void
    {
        if ($this->hasDifferentStoredText($storedText, $text)) {
            throw UploadChunkConflict::atPosition();
        }
    }

    /**
     * Refuses a chunk that is not the next one, overruns the declared size, or comes after the seal.
     *
     * @throws UploadInvalid
     */
    private function assertNextChunk(int $position, int $bytes): void
    {
        if ($this->hasUnappendableChunk($position, $bytes)) {
            throw UploadInvalid::forChunk();
        }
    }

    /**
     * Refuses a seal of an upload that is short of its size or does not match its digest.
     *
     * @throws UploadIncomplete
     */
    private function assertComplete(string $body): void
    {
        if ($this->hasIncompleteBody($body)) {
            throw UploadIncomplete::forUpload();
        }
    }

    /**
     * Refuses an upload of another type or already used as expired, and one not sealed as incomplete.
     *
     * @throws UploadExpired
     * @throws UploadIncomplete
     */
    private function assertConsumableAs(UploadType $type): void
    {
        if ($this->hasUnavailableBody($type)) {
            throw UploadExpired::forUpload();
        }

        if ($this->sealed_at === null) {
            throw UploadIncomplete::forUpload();
        }
    }

    // ----------[ Internals ]----------

    private static function isDigest(string $digest): bool
    {
        return strlen($digest) === 64 && ctype_xdigit($digest);
    }

    private function setDeclaration(UploadType $type, int $bytes, string $digest, ProjectOwner $owner): void
    {
        $this->project_id = $owner->projectId();
        $this->type = $type;
        $this->bytes = $bytes;
        $this->digest = strtolower($digest);
        $this->expires_at = CarbonImmutable::now()->addDay();
    }

    // ----------[ Scopes ]----------

    /**
     * The uploads still open: not expired and not consumed.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function inProgress(Builder $query): void
    {
        $query->unexpired()->unconsumed();
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function unexpired(Builder $query): void
    {
        $query->where('expires_at', '>', CarbonImmutable::now());
    }

    /**
     * The uploads already sealed.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function alreadySealed(Builder $query): void
    {
        $query->whereNotNull('sealed_at');
    }

    /**
     * The uploads no read has taken yet.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function unconsumed(Builder $query): void
    {
        $query->whereNull('consumed_at');
    }

    /**
     * The uploads of every session, not only the current one.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function acrossSessions(Builder $query): void
    {
        $query->withoutGlobalScope(self::SESSION_SCOPE);
    }

    /**
     * The uploads expired at the moment.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function expiredAt(Builder $query, CarbonImmutable $moment): void
    {
        $query->where('expires_at', '<=', $moment);
    }

    /**
     * The uploads of every session whose time ran out, pruned one by one so each deletion runs its own clean-up.
     *
     * @return Builder<self>
     */
    public function prunable(): Builder
    {
        return self::query()->acrossSessions()->expiredAt(CarbonImmutable::now());
    }

    private function isStoredPosition(int $position): bool
    {
        return $position >= 0 && $position < $this->next_index;
    }

    private static function hasInvalidUploadMetadata(int $bytes, string $digest): bool
    {
        return $bytes < 1 || $bytes > UploadLimit::Total->value || ! self::isDigest($digest);
    }

    private static function hasInvalidChunk(int $bytes, string $text, string $digest): bool
    {
        return $bytes < 1 || $bytes > UploadLimit::Chunk->value || ! mb_check_encoding($text, 'UTF-8')
            || ! hash_equals(hash('sha256', $text), strtolower($digest));
    }

    /** @param  \PhpOption\Option<*>  $storedText */
    private function hasDifferentStoredText(Option $storedText, string $text): bool
    {
        return $storedText->isEmpty() || $storedText->get() !== $text;
    }

    /** @phpstan-assert-if-false =null $this->sealed_at */
    private function hasUnappendableChunk(int $position, int $bytes): bool
    {
        return $position !== $this->next_index || $this->received_bytes + $bytes > $this->bytes
            || $this->sealed_at !== null;
    }

    private function hasIncompleteBody(string $body): bool
    {
        return $this->received_bytes !== $this->bytes || ! hash_equals($this->digest, hash('sha256', $body));
    }

    /** @phpstan-assert-if-false =null $this->consumed_at */
    private function hasUnavailableBody(UploadType $type): bool
    {
        return $this->type !== $type || $this->consumed_at !== null;
    }
}
