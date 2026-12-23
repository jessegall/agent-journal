<?php

declare(strict_types=1);

namespace App\Engine\Docker\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Records\Attributes\ExternalId;
use Spatie\LaravelData\Attributes\MapInputName;

/**
 * One image as Docker lists it: its id and the names it is held under.
 */
final class ImageSummary extends JournalDto
{
    /**
     * @param  string  $id
     * @param  list<string>  $repoTags
     */
    public function __construct(
        #[MapInputName('Id')]
        #[ExternalId('Docker')]
        public readonly string $id,
        #[MapInputName('RepoTags')]
        public readonly array $repoTags,
    ) {}
}
