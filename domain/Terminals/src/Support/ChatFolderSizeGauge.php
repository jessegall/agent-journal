<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Health\Contracts\HealthGauge;
use App\Engine\Health\Data\HealthCauseData;
use App\Engine\Health\Dto\HealthReading;
use App\Engine\Health\Enums\HealthMeasure;
use App\Engine\Health\Enums\HealthUnit;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Override;

/**
 * Reads how much the folders of chats take on the machines of the users. Nearly all of it is what agents read and wrote.
 */
final readonly class ChatFolderSizeGauge implements HealthGauge
{
    /**
     * How many bytes they may take together.
     */
    private const int LIMIT = 40 * 1024 ** 3;

    public function __construct(private MachineSizeCache $sizes) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(): Option
    {
        $sizes = $this->sizes->allOf(HealthMeasure::ChatFolders);

        if ($sizes === []) {
            return new None();
        }

        $causes = array_map(self::causeOf(...), array_keys($sizes), array_values($sizes));

        return new Some(new HealthReading(HealthMeasure::ChatFolders, (float) array_sum($sizes), self::LIMIT, $causes));
    }

    /**
     * The project with what the folders of its chats take.
     */
    private static function causeOf(string $projectFolder, int $bytes): HealthCauseData
    {
        return HealthCauseData::of(basename($projectFolder), HealthUnit::Bytes->write($bytes));
    }
}
