<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Data;

use App\Engine\Data\CommandData;
use App\Engine\Data\Contracts\StagedData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Core\Inboxes\Support\StagedFile;
use Illuminate\Http\UploadedFile;
use Override;

/**
 * The file a new upload stores, written to the disk before the command runs.
 */
final class CreateUploadData extends CommandData implements StagedData
{
    /**
     * The file once it is written to the disk; none before.
     *
     * @var Option<StagedFile>
     */
    private Option $staged;

    public function __construct(
        public readonly UploadedFile $file,
    ) {
        $this->staged = new None();
    }

    /**
     * The values, checked by their rules.
     */
    public static function new(UploadedFile $file): static
    {
        return self::validateAndCreate(get_defined_vars());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function stage(): void
    {
        $this->stagedFile();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function dropStaged(): void
    {
        foreach ($this->staged as $staged) {
            $staged->drop();
        }

        // A later command with the same data writes the file anew.
        $this->staged = new None();
    }

    /**
     * The file written to the disk, written now when it was not yet.
     */
    public function stagedFile(): StagedFile
    {
        $staged = $this->staged->getOrCall(fn (): StagedFile => StagedFile::of($this->file));

        $this->staged = new Some($staged);

        return $staged;
    }
}
