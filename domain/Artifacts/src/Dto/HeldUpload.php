<?php

declare(strict_types=1);

namespace Domain\Artifacts\Dto;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Artifacts\Enums\ArtifactFileType;

/**
 * A file of a publish written beside the kept ones, before room is taken for it.
 */
final readonly class HeldUpload
{
    /**
     * @param  string  $path
     * @param  ArtifactFileType  $type
     * @param  HeldFile  $held
     * @param  Option<string>  $uploadId  the upload its bytes came from
     */
    public function __construct(
        public string $path,
        public ArtifactFileType $type,
        public HeldFile $held,
        public Option $uploadId = new None(),
    ) {}
}
