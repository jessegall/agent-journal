<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Projects\Data\TransferChangeData;
use Domain\Projects\Data\TransferPreviewData;
use Domain\Projects\Dto\ListedFile;
use Domain\Projects\Dto\ListedFolder;
use Domain\Projects\Enums\TransferChangeType;

/**
 * Works out what differs between the linked machine's files and the journal's, per direction, against the commit
 * both started from; without that commit a file that differs on both sides counts as changed on both.
 */
final readonly class TransferPreviewer
{
    /**
     * The changes each direction would make, sorted by path.
     */
    public static function preview(ListedFolder $machine, ListedFolder $server): TransferPreviewData
    {
        $base = $server->base->orElse($machine->base)->getOrElse([]);
        $unsupportedPaths = array_unique([...$machine->unsupported, ...$server->unsupported]);

        sort($unsupportedPaths);

        return TransferPreviewData::from([
            'sending' => self::changesToward($machine, $server, $base),
            'getting' => self::changesToward($server, $machine, $base),
            'unsupported' => $unsupportedPaths,
        ]);
    }

    /**
     * What sending the files of one side to the other would change there: each file the first side changed since the
     * base, and each file both sides changed.
     *
     * @param  ListedFolder  $from
     * @param  ListedFolder  $to
     * @param  array<string, ListedFile>  $base
     * @return list<TransferChangeData>
     */
    private static function changesToward(ListedFolder $from, ListedFolder $to, array $base): array
    {
        $paths = array_keys($from->files + $to->files + $base);
        $changes = [];

        sort($paths);

        foreach ($paths as $path) {
            $onSource = self::fileAt($from->files, $path);
            $onDestination = self::fileAt($to->files, $path);
            $inBase = self::fileAt($base, $path);
            $isChangedAtSource = ! self::isSame($onSource, $inBase);
            $isChangedAtDestination = ! self::isSame($onDestination, $inBase);
            $isChangedOnBothSides = $isChangedAtSource && $isChangedAtDestination;

            if (self::isSame($onSource, $onDestination)) {
                continue;
            }

            if ($isChangedOnBothSides) {
                $changes[] = self::changeOnBothSides($path, $onSource, $onDestination);
            } elseif ($isChangedAtSource) {
                $changes[] = self::changeOf($path, $onSource, $onDestination);
            }
        }

        return $changes;
    }

    /**
     * The file at the path, when the list holds one.
     *
     * @param  array<string, ListedFile>  $files
     * @param  string  $path
     * @return Option<ListedFile>
     */
    private static function fileAt(array $files, string $path): Option
    {
        if (array_key_exists($path, $files)) {
            return new Some($files[$path]);
        }

        return None::create();
    }

    /**
     * Whether two places hold the same file, or both hold none.
     *
     * @param  Option<ListedFile>  $first
     * @param  Option<ListedFile>  $second
     * @return bool
     */
    private static function isSame(Option $first = new None(), Option $second = new None()): bool
    {
        $firstIdentity = $first->map(self::identityOf(...))->getOrElse('');
        $secondIdentity = $second->map(self::identityOf(...))->getOrElse('');

        return $firstIdentity === $secondIdentity;
    }

    /**
     * The file's mode and contents id as one value.
     */
    private static function identityOf(ListedFile $file): string
    {
        return $file->identity();
    }

    /**
     * What sending the file from where it changed does where it goes: it is added, changed or deleted there.
     *
     * @param  string  $path
     * @param  Option<ListedFile>  $from
     * @param  Option<ListedFile>  $to
     * @return TransferChangeData
     */
    private static function changeOf(
        string $path,
        Option $from = new None(),
        Option $to = new None(),
    ): TransferChangeData {
        if ($to->isEmpty()) {
            return TransferChangeData::of($path, TransferChangeType::Added, $from->get(), false);
        }

        if ($from->isEmpty()) {
            return TransferChangeData::of($path, TransferChangeType::Deleted, $to->get(), false);
        }

        $isModeOnly = $from->get()->differsOnlyInModeFrom($to->get());

        return TransferChangeData::of($path, TransferChangeType::Changed, $from->get(), $isModeOnly);
    }

    /**
     * A file changed on both sides, seen from the side whose version would win.
     *
     * @param  string  $path
     * @param  Option<ListedFile>  $from
     * @param  Option<ListedFile>  $to
     * @return TransferChangeData
     */
    private static function changeOnBothSides(
        string $path,
        Option $from = new None(),
        Option $to = new None(),
    ): TransferChangeData {
        $file = $from->orElse($to)->get();

        return TransferChangeData::of($path, TransferChangeType::ChangedOnBothSides, $file, false);
    }
}
