<?php

declare(strict_types=1);

namespace App\Engine\Docker\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Records\Attributes\ExternalId;
use Spatie\LaravelData\Attributes\MapInputName;

/**
 * The machine Docker builds and runs images on: its daemon's id, and its system and processor.
 */
final class ImageMachine extends JournalDto
{
    /**
     * The processor names Docker's info gives, by the name an image's platform uses for them.
     */
    private const array ARCHITECTURES = [
        'x86_64' => 'amd64',
        'aarch64' => 'arm64',
        'armv7l' => 'arm',
    ];

    public function __construct(
        #[MapInputName('ID')]
        #[ExternalId('Docker')]
        public readonly string $id,
        #[MapInputName('OSType')]
        public readonly string $os,
        #[MapInputName('Architecture')]
        public readonly string $architecture,
    ) {}

    /**
     * The platform images of this machine run on, such as linux/arm64, named as an image's platform names it.
     */
    public function platform(): string
    {
        $architecture = self::ARCHITECTURES[$this->architecture] ?? $this->architecture;

        return "{$this->os}/{$architecture}";
    }
}
