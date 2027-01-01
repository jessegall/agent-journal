<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Engine\Docker\Dto\DiskSpace;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Settings\Contracts\Settings;
use App\Engine\Storage\Commands\ClearStorage\ClearStorageCommand;
use App\Engine\Storage\Dto\StorageShare;
use App\Engine\Storage\Enums\StorageKind;
use App\Engine\Storage\StorageLimit;
use App\Engine\Storage\StorageReport;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\PageActionData;
use App\Http\Data\Storage\StorageData;
use App\Http\Data\Storage\StorageRowData;
use App\Http\Pages\Contracts\PageResolver;
use Override;

/**
 * Builds the Storage section from what was measured last; it asks no Docker and reads no folder.
 *
 * @implements PageResolver<StorageData>
 */
final readonly class StorageDataResolver implements PageResolver
{
    public function __construct(
        private StorageReport $report,
        private Settings $settings,
    ) {}

    /**
     * The total against the limit, and each measured kind.
     */
    #[Override]
    public function resolve(): StorageData
    {
        $shares = $this->report->shares();
        $total = array_sum(array_column($shares, 'bytes'));
        $clearable = array_sum(array_column($shares, 'clearableBytes'));
        $limit = $this->settings->numberOf(StorageLimit::SETTING) * StorageLimit::GIGABYTE;

        $rows = [];

        foreach (StorageKind::cases() as $kind) {
            $ofKind = array_values(array_filter($shares, static fn (StorageShare $share): bool => $share->kind->is($kind)));

            if ($ofKind !== []) {
                $rows[] = $this->rowOf($kind, $ofKind, $total);
            }
        }

        $cache = __('core.pages.settings.storage.used', [
            'used' => self::sizeOf($clearable),
            'limit' => self::sizeOf($limit),
        ]);

        return new StorageData(self::sizeOf($total), $cache, $rows, $this->warning($clearable));
    }

    /**
     * The warning for a disk that has less than ten percent free.
     *
     * @param  int  $clearable
     * @return Option<string>
     */
    private function warning(int $clearable): Option
    {
        $isLow = $this->report->disk()->filter(static fn (DiskSpace $space): bool => $space->shortageBytes() > 0);

        return $isLow->map(static fn (): string => $clearable > 0
            ? __('core.pages.settings.storage.low')
            : __('core.pages.settings.storage.short'));
    }

    /**
     * The row of the kind.
     *
     * @param  StorageKind  $kind
     * @param  non-empty-list<StorageShare>  $shares
     * @param  int  $total
     * @return StorageRowData
     */
    private function rowOf(StorageKind $kind, array $shares, int $total): StorageRowData
    {
        $bytes = array_sum(array_map(static fn (StorageShare $share): int => $share->bytes, $shares));
        $percent = (int) round($bytes / max(1, $total) * 100);

        $size = __('core.pages.settings.storage.size', [
            'size' => self::sizeOf($bytes),
            'percent' => $percent,
        ]);

        $linked = array_find($shares, static fn (StorageShare $share): bool => $share->href->isDefined());
        $href = Option::fromValue($linked)->flatMap(static fn (StorageShare $share): Option => $share->href);

        $clearable = array_sum(array_column($shares, 'clearableBytes'));

        return new StorageRowData($kind->value, $kind->label(), $size, $href, $this->clearOf($kind, $clearable));
    }

    /**
     * The button that clears the kind; none for one that cannot be made again or takes nothing.
     *
     * @param  StorageKind  $kind
     * @param  int  $bytes
     * @return Option<PageActionData>
     */
    private function clearOf(StorageKind $kind, int $bytes): Option
    {
        if ($bytes === 0) {
            return new None();
        }

        $address = ReaderActionAddress::withoutRecord(ClearStorageCommand::class, ['kind' => $kind->value]);
        $label = __('core.pages.settings.storage.clear');
        $confirm = __('core.pages.settings.storage.clear_confirm', ['kind' => $kind->label()]);

        return new Some(PageActionData::post($label, $address)->withConfirm($confirm)->asDangerous());
    }

    /**
     * The bytes in GB or MB.
     */
    private static function sizeOf(int $bytes): string
    {
        if ($bytes < StorageLimit::GIGABYTE) {
            return __('core.pages.settings.storage.megabytes', ['count' => (int) ceil($bytes / 1048576)]);
        }

        $gigabytes = round($bytes / StorageLimit::GIGABYTE, 1);

        return __('core.pages.settings.storage.gigabytes', ['count' => $gigabytes]);
    }
}
