<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Data;

use App\Engine\Data\CommandData;
use App\Engine\Data\Contracts\StagedBeforeLock;
use App\Engine\Domains\ArgumentReader;
use App\Engine\Domains\Attributes\ChildValue;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Attributes\WithoutKey;
use Domain\Core\Inboxes\Attributes\UploadedFiles;
use Illuminate\Http\UploadedFile;
use Override;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\RequiredWithout;

/**
 * What a new message is written with: its body, which may be empty when files come with it, and its files, written to
 * the disk before its chat is locked.
 */
final class CreateMessageData extends CommandData implements StagedBeforeLock
{
    /**
     * The most characters the body of a message holds.
     */
    public const int BODY_LENGTH_LIMIT = 20_000;

    /**
     * An upload of each file, once made; none before.
     *
     * @var Option<list<CreateUploadData>>
     */
    private Option $uploads;

    /**
     * @param  string  $body
     * @param  list<UploadedFile>  $files  the files sent with it, stored as uploads of the inbox first
     * @param  bool  $requestsAnswer  whether the author needs a reply to this message
     */
    public function __construct(
        #[RequiredWithout('files'), Max(self::BODY_LENGTH_LIMIT), WithoutKey]
        public readonly string $body,
        #[ChildValue]
        #[UploadedFiles]
        public readonly array $files = [],
        public readonly bool $requestsAnswer = false,
    ) {
        $this->uploads = new None();
    }

    /**
     * The values, checked by their rules.
     *
     * @param  string  $body
     * @param  UploadedFile|list<UploadedFile>  ...$files
     * @return static
     */
    public static function new(string $body, UploadedFile|array ...$files): static
    {
        return self::validateAndCreate([
            'body' => $body,
            'files' => ArgumentReader::itemsOf($files),
        ]);
    }

    /**
     * The same message, whose author needs a reply to it or not.
     */
    public function withAnswerRequested(bool $requestsAnswer): self
    {
        return new self($this->body, $this->files, $requestsAnswer);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function stage(): void
    {
        foreach ($this->uploads() as $upload) {
            $upload->stage();
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function dropStaged(): void
    {
        foreach ($this->uploads() as $upload) {
            $upload->dropStaged();
        }
    }

    /**
     * An upload of each file sent with it, made once, so a file staged before the lock is the one stored.
     *
     * @return list<CreateUploadData>
     */
    public function uploads(): array
    {
        $uploads = $this->uploads->getOrCall(fn (): array => array_map(CreateUploadData::new(...), $this->files));

        $this->uploads = new Some($uploads);

        return $uploads;
    }
}
