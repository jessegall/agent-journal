<?php

declare(strict_types=1);

namespace Domain\Projects\Dtos;

use App\Engine\Data\JournalDto;
use Domain\Projects\Enums\BackupDisk;
use Domain\Projects\Exceptions\ProjectRefused;
use Illuminate\Support\Str;

/**
 * What the backup script printed: the key, location, digest and disk of the backup, or why it refused it.
 */
final class ProjectBackupReport extends JournalDto
{
    /**
     * @param  array<string, string>  $values  each printed line by its first word
     */
    public function __construct(public readonly array $values) {}

    /**
     * The report of the printed lines.
     */
    public static function fromPrinted(string $printed): self
    {
        $values = [];
        $text = trim($printed);
        $lines = explode("\n", $text);

        foreach ($lines as $line) {
            $values[Str::before($line, ' ')] = Str::after($line, ' ');
        }

        return new self($values);
    }

    /**
     * Refuses a backup the script did not write, with the reason it gave.
     */
    public function assertWritten(): void
    {
        if (! array_key_exists('refused', $this->values)) {
            return;
        }

        $refusal = $this->values['refused'];
        $detail = Str::after($refusal, ' ');

        throw match (Str::before($refusal, ' ')) {
            'lfs' => ProjectRefused::backupLfs($detail),
            'submodule' => ProjectRefused::backupSubmodule($detail),
            'no_capacity' => ProjectRefused::backupNoCapacity((int) $detail),
            default => ProjectRefused::backupUnsaved(),
        };
    }

    /**
     * The secret key that opens the backup.
     */
    public function key(): string
    {
        return $this->values['key'] ?? throw ProjectRefused::backupUnsaved();
    }

    /**
     * The backup's file in the backups folder.
     */
    public function location(): string
    {
        return $this->values['location'] ?? throw ProjectRefused::backupUnsaved();
    }

    /**
     * The sha256 of the encrypted file.
     */
    public function digest(): string
    {
        return $this->values['digest'] ?? throw ProjectRefused::backupUnsaved();
    }

    /**
     * Whether the backup lies on the disk of the files it holds.
     */
    public function disk(): BackupDisk
    {
        $disk = $this->values['disk'] ?? throw ProjectRefused::backupUnsaved();

        return BackupDisk::from($disk);
    }
}
