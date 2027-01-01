<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Settings\Contracts\Settings;
use App\Engine\Storage\Commands\ClearStorage\ClearStorageCommand;
use App\Engine\Storage\Contracts\ClearableStorageSource;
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
        private Journal $journal,
    ) {}

    /**
     * The total against the limit, and each measured kind.
     */
    #[Override]
    public function resolve(): StorageData
    {
        $shares = $this->report->shares();
        $total = $this->report->totalBytes();
        $limit = $this->settings->numberOf(StorageLimit::SETTING) * StorageLimit::GIGABYTE;

        $rows = [];

        foreach (StorageKind::cases() as $kind) {
            $ofKind = array_values(array_filter($shares, static fn (StorageShare $share): bool => $share->kind->is($kind)));

            if ($ofKind !== []) {
                $rows[] = $this->rowOf($kind, $ofKind, $total);
            }
        }

        $used = __('core.pages.settings.storage.used', [
            'used' => self::sizeOf($total),
            'limit' => self::sizeOf($limit),
        ]);

        return new StorageData($used, $rows, $this->warning());
    }

    /**
     * What the user has to know when clearing was not enough.
     *
     * @return Option<string>
     */
    private function warning(): Option
    {
        if ($this->report->isShort()) {
            return new Some(__('core.pages.settings.storage.short'));
        }

        return new None();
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

        return new StorageRowData($kind->value, $kind->label(), $size, $href, $this->clearOf($kind, $bytes));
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
        if ($bytes === 0 || ! in_array($kind, $this->clearedKinds(), true)) {
            return new None();
        }

        $address = ReaderActionAddress::withoutRecord(ClearStorageCommand::class, ['kind' => $kind->value]);
        $label = __('core.pages.settings.storage.clear');
        $confirm = __('core.pages.settings.storage.clear_confirm', ['kind' => $kind->label()]);

        return new Some(PageActionData::post($label, $address)->withConfirm($confirm)->asDangerous());
    }

    /**
     * The kinds a switched-on part can clear.
     *
     * @return list<StorageKind>
     */
    private function clearedKinds(): array
    {
        $sources = $this->journal->extensions()->implementing(ClearableStorageSource::class)->make();

        return array_map(static fn (ClearableStorageSource $source): StorageKind => $source->clearedKind(), $sources);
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
