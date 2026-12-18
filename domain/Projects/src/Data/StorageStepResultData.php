<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Casts\OptionCast;
use App\Engine\Data\JournalData;
use App\Engine\Docker\Data\VolumeInspectionData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;

/**
 * What a step of work on a project's files found or made, kept together with the step: the volume it made, where the backup
 * it wrote lies, how the test restore went, or where the checkout it prepared starts.
 */
final class StorageStepResultData extends JournalData
{
    /**
     * @param  Option<VolumeInspectionData>  $volume
     * @param  Option<WrittenBackupData>  $writtenBackup
     * @param  Option<TestedRestoreData>  $testedRestore
     * @param  Option<PreparedCheckoutData>  $preparedCheckout
     */
    public function __construct(
        #[WithCastAndTransformer(OptionCast::class, VolumeInspectionData::class)]
        public readonly Option $volume,
        #[WithCastAndTransformer(OptionCast::class, WrittenBackupData::class)]
        public readonly Option $writtenBackup,
        #[WithCastAndTransformer(OptionCast::class, TestedRestoreData::class)]
        public readonly Option $testedRestore,
        #[WithCastAndTransformer(OptionCast::class, PreparedCheckoutData::class)]
        public readonly Option $preparedCheckout,
    ) {}

    /**
     * The result of a step that only had to be done.
     */
    public static function nothing(): self
    {
        return new self(None::create(), None::create(), None::create(), None::create());
    }

    /**
     * The result of a step that made or checked the volume.
     */
    public static function ofVolume(VolumeInspectionData $volume): self
    {
        return new self(new Some($volume), None::create(), None::create(), None::create());
    }

    /**
     * The result of a step that wrote a backup.
     */
    public static function ofWrittenBackup(WrittenBackupData $written): self
    {
        return new self(None::create(), new Some($written), None::create(), None::create());
    }

    /**
     * The result of a step that restored a backup to test it.
     */
    public static function ofTestedRestore(TestedRestoreData $tested): self
    {
        return new self(None::create(), None::create(), new Some($tested), None::create());
    }

    /**
     * The result of a step that prepared a checkout, with the volume of a separate copy.
     *
     * @param  PreparedCheckoutData  $prepared
     * @param  Option<VolumeInspectionData>  $volume
     * @return self
     */
    public static function ofPreparedCheckout(PreparedCheckoutData $prepared, Option $volume): self
    {
        return new self($volume, None::create(), None::create(), new Some($prepared));
    }
}
