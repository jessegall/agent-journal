<?php

declare(strict_types=1);

namespace App\Agents\Inputs\Dtos;

use App\Access\Dtos\AccessOperationDeclaration;
use App\Agents\Exceptions\UnreadablePayload;
use App\Support\Files\Enums\FileOperation;
use Spatie\LaravelData\Dto;

/**
 * The files one edit changes, in the order the driver changes them.
 *
 * @deprecated
 */
final class FileChangeList extends Dto
{
    private const string PATCH_FILE_LINE = '/^\*\*\* (Add|Update|Delete) File: (.+)$/m';

    private const string PATCH_MOVED_FILE = '/^\*\*\* Update File: (.+)\n\*\*\* Move to: (.+)$/m';

    /**
     * @param  list<FileChange>  $changes
     */
    public function __construct(public readonly array $changes) {}

    /**
     * Every file a patch adds, updates or deletes, in the order the patch names them; a moved file is deleted at its
     * source and written at its destination.
     */
    public static function fromPatch(string $patch): self
    {
        preg_match_all(self::PATCH_FILE_LINE, $patch, $matches, PREG_SET_ORDER);

        if (self::hasNoMatches($matches)) {
            throw UnreadablePayload::forValue('patch', 'without a file');
        }

        preg_match_all(self::PATCH_MOVED_FILE, $patch, $moves, PREG_SET_ORDER);
        $movedSources = self::movedSourcesOf($moves);

        $changes = array_map(fn (array $match) => self::changeOf($match, $movedSources), $matches);

        $destinations = self::destinationsOf($moves);

        return new self([...$changes, ...$destinations]);
    }

    /**
     * @return list<string>
     */
    public function paths(): array
    {
        return array_map(fn (FileChange $change) => $change->path, $this->changes);
    }

    /**
     * Every change as an operation, so a policy judges the whole edit before any part of it runs.
     *
     * @return list<AccessOperationDeclaration>
     */
    public function operations(): array
    {
        return array_map(fn (FileChange $change) => $change->asOperation(), $this->changes);
    }

    /**
     * The change a patch's file line makes: a file moved away is deleted where it was.
     *
     * @param  array<int, string>  $match
     * @param  list<string>  $movedSources
     */
    private static function changeOf(array $match, array $movedSources): FileChange
    {
        $path = trim($match[2]);

        if (self::wasMoved($path, $movedSources)) {
            return new FileChange($path, FileOperation::Delete);
        }

        return new FileChange($path, FileOperation::fromPatchAction($match[1]));
    }

    /**
     * The files the patch moves away from.
     *
     * @param  list<array<int, string>>  $moves
     * @return list<string>
     */
    private static function movedSourcesOf(array $moves): array
    {
        return array_map(fn (array $move) => trim($move[1]), $moves);
    }

    /**
     * The files the patch moves to, each written.
     *
     * @param  list<array<int, string>>  $moves
     * @return list<FileChange>
     */
    private static function destinationsOf(array $moves): array
    {
        return array_map(fn (array $move) => new FileChange(trim($move[2]), FileOperation::Write), $moves);
    }

    /** @param  array<array-key, mixed>  $sources */
    private static function wasMoved(string $path, array $sources): bool
    {
        return in_array($path, $sources, true);
    }

    /**
     * @param  array<array-key, mixed>  $matches
     *
     * @phpstan-assert-if-true array{} $matches
     */
    private static function hasNoMatches(array $matches): bool
    {
        return $matches === [];
    }
}
