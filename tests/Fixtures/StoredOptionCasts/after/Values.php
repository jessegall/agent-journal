<?php

declare(strict_types=1);

namespace Tests\Fixtures\StoredOptionCasts;

use App\Casts\OptionCast;
use App\Engine\Data\JournalData;
use App\Engine\Data\JournalDto;
use App\Engine\Options\Option as Maybe;
use DateTimeImmutable;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;

final class DriverImageData extends JournalData
{
    /** @param Maybe<SealPaths> $sealPaths */
    public function __construct(
        #[WithCast(OptionCast::class, SealPaths::class)]
        public Maybe $sealPaths,
    ) {}
}

final class SealPaths extends JournalData
{
    public function __construct(public string $root) {}
}

final class StateValue extends JournalData
{
    public function __construct(
        /** @var Maybe<\Tests\Fixtures\StoredOptionCasts\SavedDetail> */
        #[WithCast(OptionCast::class, SavedDetail::class)]
        public Maybe $detail,
    ) {}
}

final class SavedDetail extends JournalDto
{
    /**
     * @param  Maybe<Mode>  $mode
     * @param  Maybe<Mode>  $fixed
     * @param  Maybe<string>  $label
     * @param  Maybe<DateTimeImmutable>  $time
     */
    public function __construct(
        #[WithCast(OptionCast::class, Mode::class)]
        public Maybe $mode,
        #[WithCastAndTransformer(OptionCast::class, Mode::class)]
        public Maybe $fixed,
        public Maybe $label,
        public Maybe $time,
    ) {}
}

enum Mode: string
{
    case Read = 'read';
}

final class OnlySent extends JournalData
{
    /** @param Maybe<Mode> $mode */
    public function __construct(public Maybe $mode) {}
}
