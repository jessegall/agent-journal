<?php

declare(strict_types=1);

namespace App\Engine\Recordings;

use App\Engine\Recordings\Data\RecordedMessageData;
use Carbon\CarbonImmutable;
use Illuminate\Filesystem\Filesystem;

/**
 * The file of a recording, one line of JSON for each command and event. It may hold private texts, so only the user the
 * journal runs as reads it, and it lies where Git, an image and the web server never look.
 */
final readonly class RecordingFile
{
    private const string FOLDER = 'recordings';

    private function __construct(private Filesystem $files, public string $path) {}

    /**
     * An empty file for a recording that starts now.
     */
    public static function create(Filesystem $files): self
    {
        $folder = storage_path(self::FOLDER);
        $name = CarbonImmutable::now()->format('Y-m-d-His');
        $file = new self($files, "{$folder}/{$name}.jsonl");

        $files->ensureDirectoryExists($folder, 0700);
        $files->put($file->path, '');
        $files->chmod($file->path, 0600);

        return $file;
    }

    /**
     * Adds the line at the end.
     */
    public function add(RecordedMessageData $message): void
    {
        $this->files->append($this->path, $message->toJson(JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n");
    }
}
