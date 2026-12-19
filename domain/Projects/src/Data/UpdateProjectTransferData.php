<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\CommandData;
use App\Engine\Options\Option;
use Domain\Projects\Dto\ListedFolder;
use Domain\Projects\Enums\ProjectTransferStatus;
use Spatie\LaravelData\Attributes\Validation\Filled;
use Spatie\LaravelData\Optional;

/**
 * How far a transfer is, with the digest of the journal's file list, the commit both sides started from and the preview,
 * once known.
 */
final class UpdateProjectTransferData extends CommandData
{
    /**
     * @param  ProjectTransferStatus  $status
     * @param  string|Optional  $serverListDigest
     * @param  string|Optional  $base
     * @param  TransferPreviewData|Optional  $preview
     * @param  list<string>|Optional  $leftPaths
     */
    public function __construct(
        public readonly ProjectTransferStatus $status,
        #[Filled]
        public readonly string|Optional $serverListDigest = new Optional(),
        #[Filled]
        public readonly string|Optional $base = new Optional(),
        public readonly TransferPreviewData|Optional $preview = new Optional(),
        public readonly array|Optional $leftPaths = new Optional(),
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  ProjectTransferStatus  $status
     * @param  string|Optional  $serverListDigest
     * @param  string|Optional  $base
     * @param  TransferPreviewData|Optional  $preview
     * @param  list<string>|Optional  $leftPaths
     * @return static
     */
    public static function new(
        ProjectTransferStatus $status,
        string|Optional $serverListDigest = new Optional(),
        string|Optional $base = new Optional(),
        TransferPreviewData|Optional $preview = new Optional(),
        array|Optional $leftPaths = new Optional(),
    ): static {
        return self::validateAndCreate(get_defined_vars());
    }

    /**
     * A transfer whose files are packed for the machine to download.
     */
    public static function ready(): self
    {
        return self::new(ProjectTransferStatus::Ready);
    }

    /**
     * A transfer whose files arrived on the machine, but for those it left alone because they changed there.
     *
     * @param  list<string>  $leftPaths
     * @return self
     */
    public static function placed(array $leftPaths): self
    {
        return self::new(ProjectTransferStatus::Completed, leftPaths: $leftPaths);
    }

    /**
     * A transfer whose files could not be listed or moved.
     */
    public static function failed(): self
    {
        return self::new(ProjectTransferStatus::Failed);
    }

    /**
     * A transfer with its preview, the digest of the journal's list and the commit both sides started from when the
     * journal holds it.
     *
     * @param  ListedFolder  $server
     * @param  TransferPreviewData  $preview
     * @param  Option<string>  $base
     * @return self
     */
    public static function previewed(ListedFolder $server, TransferPreviewData $preview, Option $base): self
    {
        $values = [
            'status' => ProjectTransferStatus::Previewed,
            'serverListDigest' => $server->digest,
            'preview' => $preview,
        ];

        foreach ($base as $commit) {
            $values['base'] = $commit;
        }

        return self::validateAndCreate($values);
    }
}
