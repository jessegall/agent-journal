<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Spatie\LaravelData\Attributes\Validation\Filled;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Present;
use Spatie\LaravelData\Attributes\Validation\Regex;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One program of a release archive: the file in it, the command agents run it by, and what its check runs it with. Its
 * digest is known once the archive was checked.
 */
#[TypeScript]
final class ArchiveFileData extends JournalData
{
    /**
     * @param  string  $member
     * @param  string  $command
     * @param  string  $arguments
     * @param  Option<string>  $sha256  none until the archive was checked
     */
    public function __construct(
        #[Trimmed]
        #[Filled, Max(500)]
        public readonly string $member,
        #[Trimmed]
        #[Regex('/^[a-z0-9][a-z0-9.+_-]{0,63}$/')]
        public readonly string $command,
        #[Present, Max(200)]
        public readonly string $arguments,
        public readonly Option $sha256 = new None(),
    ) {}

    /**
     * The same program with the digest its file in the archive has.
     */
    public function withDigest(string $sha256): self
    {
        return clone ($this, ['sha256' => new Some($sha256)]);
    }

    /**
     * The arguments of the check, one by one.
     *
     * @return list<string>
     */
    public function argumentList(): array
    {
        return array_values(array_filter(explode(' ', $this->arguments), static fn (string $argument): bool => Option::fromText($argument)->isDefined()));
    }
}
