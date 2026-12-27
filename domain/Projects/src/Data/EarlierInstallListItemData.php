<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\ListPageItemData;
use App\Http\Data\PageActionData;
use App\Http\Support\SizeWords;
use Carbon\CarbonImmutable;
use Domain\Projects\Commands\DeleteEarlierInstall\DeleteEarlierInstallCommand;
use Domain\Projects\Models\UnusedVolume;
use Illuminate\Support\Collection;

/**
 * All that one earlier install of the journal left, as one row of the list: how many folders, how much they hold, the
 * folders themselves and the way to delete them at once.
 */
final class EarlierInstallListItemData extends ListPageItemData
{
    /**
     * @param  string  $key
     * @param  string  $label
     * @param  Option<string>  $line
     * @param  PageActionData  $deletion
     * @param  list<EarlierInstallPartData>  $parts
     */
    public function __construct(
        string $key,
        string $label,
        Option $line,
        public readonly PageActionData $deletion,
        public readonly array $parts,
    ) {
        parent::__construct(key: $key, label: $label, line: $line, icon: Icon::File, href: new None());
    }

    /**
     * The row of the install that made the volumes, the newest first.
     *
     * @param  Collection<int, UnusedVolume>  $volumes
     * @return self
     */
    public static function ofVolumes(Collection $volumes): self
    {
        $newest = $volumes->firstOrFail();
        $label = self::labelOf($volumes);
        $folders = trans_choice('projects.earlier_install.folders', $volumes->count());
        $size = self::sizeOf($volumes);

        return new self(
            $newest->installKey(),
            $label,
            new Some(implode(' · ', [$folders, ...$size])),
            self::deletionOf($newest, $label, $folders, $size),
            $volumes->map(EarlierInstallPartData::ofVolume(...))->values()->all(),
        );
    }

    /**
     * What the install is called: the days on which it made something.
     *
     * @param  Collection<int, UnusedVolume>  $volumes
     * @return string
     */
    private static function labelOf(Collection $volumes): string
    {
        $newest = $volumes->firstOrFail();
        $days = self::daysOf($volumes->last()->madeAt(), $newest->madeAt());

        if ($newest->installation_id->isEmpty()) {
            return __('projects.earlier_install.unknown_label', ['days' => $days]);
        }

        return __('projects.earlier_install.label', ['days' => $days]);
    }

    /**
     * The days from the first to the last, with the month once when both fall in the same one.
     */
    private static function daysOf(CarbonImmutable $first, CarbonImmutable $last): string
    {
        $format = __('projects.earlier_install.day_format');
        $lastDay = $last->isoFormat($format);

        if ($first->isSameDay($last)) {
            return $lastDay;
        }

        $firstFormat = $first->isSameMonth($last) ? __('projects.earlier_install.day_in_month_format') : $format;
        $firstDay = $first->isoFormat($firstFormat);

        return __('projects.earlier_install.days', [
            'first' => $firstDay,
            'last' => $lastDay,
        ]);
    }

    /**
     * How much the volumes hold together; none while one of them is not measured.
     *
     * @param  Collection<int, UnusedVolume>  $volumes
     * @return Option<string>
     */
    private static function sizeOf(Collection $volumes): Option
    {
        $isMeasured = $volumes->every(static fn (UnusedVolume $volume): bool => $volume->size_bytes->isDefined());

        if (! $isMeasured) {
            return new None();
        }

        $bytes = $volumes->sum(static fn (UnusedVolume $volume): int => $volume->size_bytes->get());

        return new Some(SizeWords::of($bytes));
    }

    /**
     * Delete for the whole install, which asks first, as another journal may still use it.
     *
     * @param  UnusedVolume  $newest
     * @param  string  $label
     * @param  string  $folders
     * @param  Option<string>  $size
     * @return PageActionData
     */
    private static function deletionOf(
        UnusedVolume $newest,
        string $label,
        string $folders,
        Option $size,
    ): PageActionData {
        $address = ReaderActionAddress::of(DeleteEarlierInstallCommand::class, $newest->id, [
            'notice' => __('projects.unknown_volume.deleted'),
        ]);

        $what = implode(', ', [$folders, ...$size]);

        return PageActionData::post(__('projects.unknown_volume.delete'), $address)
            ->withConfirm(__('projects.earlier_install.delete_question', ['what' => $what]))
            ->withConfirmLine(__('projects.earlier_install.delete_line', ['name' => $label]))
            ->withConfirmLabel(__('projects.earlier_install.delete_label', ['folders' => $folders]))
            ->asDangerous();
    }
}
