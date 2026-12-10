<?php

declare(strict_types=1);

namespace Domain\Profiles\Dtos;

use App\Deprecated\Bus\Support\Validation\ValidationOnRead;
use App\Deprecated\Data\Attributes\Rules\MaxByteCount;
use Domain\Profiles\Exceptions\ProfileDraftRefused;
use Domain\Scripts\Data\ScriptSource;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Attributes\Validation\Present;
use Spatie\LaravelData\Dto;

/**
 * @deprecated
 */
#[ValidationOnRead]
final class DraftReplacement extends Dto
{
    public function __construct(
        #[Min(0), MapInputName('working_version')]
        public readonly int $version,
        #[Min(0)]
        public readonly int $start,
        #[Present, MaxByteCount(ScriptSource::BYTE_LIMIT)]
        public readonly string $before,
        #[Present, MaxByteCount(ScriptSource::BYTE_LIMIT)]
        public readonly string $after,
    ) {}

    public function assertMatches(string $source): void
    {
        if (! $this->matches($source)) {
            throw ProfileDraftRefused::changedText();
        }
    }

    public function shiftedBy(int $bytes): self
    {
        return new self($this->version, $this->start + $bytes, $this->before, $this->after);
    }

    public function end(): int
    {
        return $this->start + strlen($this->before);
    }

    private function matches(string $source): bool
    {
        $length = strlen($this->before);
        $end = $this->start + $length;

        return $this->start >= 0
            && $end <= strlen($source)
            && substr($source, $this->start, $length) === $this->before
            && mb_check_encoding($this->after, 'UTF-8')
            && mb_check_encoding(substr($source, 0, $this->start), 'UTF-8')
            && mb_check_encoding(substr($source, $end), 'UTF-8');
    }
}
