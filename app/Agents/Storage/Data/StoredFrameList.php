<?php

declare(strict_types=1);

namespace App\Agents\Storage\Data;

use App\Agents\Exceptions\StoredValueInvalid;
use App\Support\Storage\FrameRecordList;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;

/**
 * The frames column: a version and the frames, bottom first.
 *
 * @deprecated
 */
final class StoredFrameList extends Data
{
    public const int CURRENT_VERSION = 1;

    /**
     * @param  list<StoredFrame>  $frames
     */
    public function __construct(
        public readonly int $version,
        #[DataCollectionOf(StoredFrame::class)]
        public readonly array $frames,
    ) {}

    public static function fromFrameRecords(FrameRecordList $records): self
    {
        return self::from(['version' => self::CURRENT_VERSION, 'frames' => $records->all()]);
    }

    public function toRecords(): FrameRecordList
    {
        if ($this->version !== self::CURRENT_VERSION) {
            throw StoredValueInvalid::forVersion('frames', $this->version);
        }

        return new FrameRecordList(array_map(fn (StoredFrame $frame) => $frame->toRecord(), $this->frames));
    }
}
