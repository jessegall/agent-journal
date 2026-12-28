<?php

declare(strict_types=1);

namespace App\Drivers\Dto;

use App\Drivers\Enums\CheckoutFileStatus;
use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Projects\Dto\FolderEntry;
use App\Engine\Projects\Dto\FolderSnapshot;
use App\Engine\Projects\Exceptions\CheckoutFileRefused;

/**
 * What the file reader of an agent's folder printed: what it found, then the file or the paths.
 */
final class CheckoutFileOutput extends JournalDto
{
    public function __construct(
        public readonly CheckoutFileStatus $status,
        public readonly string $body,
    ) {}

    /**
     * The output read from what the container printed.
     */
    public static function fromPrinted(string $printed): self
    {
        $status = strstr($printed, "\n", true);
        $firstLine = $status === false ? $printed : $status;
        $body = substr($printed, strlen($firstLine) + 1);

        return new self(CheckoutFileStatus::from(trim($firstLine)), $body);
    }

    /**
     * The output as the container printed it.
     */
    public function printed(): string
    {
        return "{$this->status->value}\n{$this->body}";
    }

    /**
     * The file it read; none when there is none, and a refusal when it was too large or lies outside the folder.
     *
     * @param  string  $path
     * @param  int  $bytesLimit
     * @return Option<string>
     */
    public function fileAt(string $path, int $bytesLimit): Option
    {
        return match ($this->status) {
            CheckoutFileStatus::File => new Some($this->body),
            CheckoutFileStatus::TooLarge => throw CheckoutFileRefused::tooLarge($path, $bytesLimit),
            CheckoutFileStatus::Outside => throw CheckoutFileRefused::outside($path),
            CheckoutFileStatus::Private => throw CheckoutFileRefused::private($path),
            CheckoutFileStatus::Missing,
            CheckoutFileStatus::TooMany,
            CheckoutFileStatus::Written,
            CheckoutFileStatus::Changed => None::create(),
        };
    }

    /**
     * Refuses a replace that wrote nothing: the file changed since it was read, or it lies outside the folder.
     */
    public function assertWritten(string $path): void
    {
        match ($this->status) {
            CheckoutFileStatus::Changed => throw CheckoutFileRefused::changed($path),
            CheckoutFileStatus::Outside => throw CheckoutFileRefused::outside($path),
            default => null,
        };
    }

    /**
     * What the folder holds: the digest on the first line, then one entry per line.
     */
    public function folderSnapshot(): FolderSnapshot
    {
        $text = trim($this->body);
        $lines = explode("\n", $text);

        $entries = array_map(FolderEntry::fromString(...), array_slice($lines, 1));

        return new FolderSnapshot($entries, $lines[0]);
    }

    /**
     * The paths it listed, one per line; a refusal when there were more than the limit.
     *
     * @param  string  $fileName
     * @param  int  $filesLimit
     * @return list<string>
     */
    public function pathsNamed(string $fileName, int $filesLimit): array
    {
        if ($this->status->is(CheckoutFileStatus::TooMany)) {
            throw CheckoutFileRefused::tooMany($fileName, $filesLimit);
        }

        $lines = explode("\n", $this->body);
        $paths = array_filter($lines, static fn (string $line): bool => Option::fromValue($line)->isDefined());

        return array_values($paths);
    }
}
