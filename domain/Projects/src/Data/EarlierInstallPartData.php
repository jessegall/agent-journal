<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\PageActionData;
use App\Http\Support\SizeWords;
use Domain\Projects\Commands\DeleteUnusedVolume\DeleteUnusedVolumeCommand;
use Domain\Projects\Models\UnusedVolume;

/**
 * One folder an earlier install left: what it holds, the day it was made, its size and the way to delete it.
 */
final class EarlierInstallPartData extends JournalData
{
    /**
     * @param  string  $key
     * @param  string  $name
     * @param  string  $day
     * @param  Option<string>  $size  none until it is measured
     * @param  string  $rawName  the name the volume has in Docker
     * @param  PageActionData  $deletion
     */
    public function __construct(
        public readonly string $key,
        public readonly string $name,
        public readonly string $day,
        public readonly Option $size,
        public readonly string $rawName,
        public readonly PageActionData $deletion,
    ) {}

    /**
     * The volume as a part of its install.
     */
    public static function ofVolume(UnusedVolume $volume): self
    {
        $name = $volume->content()->label();
        $day = $volume->madeAt()->isoFormat(__('projects.earlier_install.day_format'));
        $size = $volume->size_bytes->map(SizeWords::of(...));
        $deletion = self::deletionOf($volume, "{$name} · {$day}", $size);

        return new self(
            $volume->id,
            $name,
            $day,
            $size,
            $volume->name,
            $deletion,
        );
    }

    /**
     * Delete for this folder alone, which asks first, as another journal may still use it.
     *
     * @param  UnusedVolume  $volume
     * @param  string  $label
     * @param  Option<string>  $size
     * @return PageActionData
     */
    private static function deletionOf(UnusedVolume $volume, string $label, Option $size): PageActionData
    {
        $address = ReaderActionAddress::of(DeleteUnusedVolumeCommand::class, $volume->id, [
            'notice' => __('projects.unknown_volume.deleted'),
        ]);

        return PageActionData::post(__('projects.unknown_volume.delete'), $address)
            ->withConfirm(self::questionOf($size))
            ->withConfirmLine(__('projects.earlier_install.delete_part_line', ['name' => $label]))
            ->asDangerous();
    }

    /**
     * What Delete asks, with the size once it is known.
     *
     * @param  Option<string>  $size
     * @return string
     */
    private static function questionOf(Option $size): string
    {
        foreach ($size as $words) {
            return __('projects.earlier_install.delete_part_sized', ['size' => $words]);
        }

        return __('projects.earlier_install.delete_part');
    }
}
