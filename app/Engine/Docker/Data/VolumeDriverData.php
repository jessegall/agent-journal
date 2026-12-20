<?php

declare(strict_types=1);

namespace App\Engine\Docker\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\MapOutputName;

/**
 * How Docker makes a volume that stands for a folder of its machine: it binds the folder where the volume is, and keeps no
 * files of its own for it.
 */
final class VolumeDriverData extends JournalData
{
    /**
     * @param  array<string, string>  $options
     */
    public function __construct(
        #[MapOutputName('Options')]
        public readonly array $options,
    ) {}

    /**
     * The driver of the volume that stands for the folder.
     */
    public static function forFolder(string $folder): self
    {
        return self::from([
            'options' => [
                'type' => 'none',
                'o' => 'bind',
                'device' => $folder,
            ],
        ]);
    }
}
