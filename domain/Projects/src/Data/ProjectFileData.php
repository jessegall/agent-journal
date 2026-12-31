<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Projects\Enums\ProjectFileType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One file of a project as it was read, with its version.
 */
#[TypeScript]
final class ProjectFileData extends JournalData
{
    /**
     * @param  ProjectFileType  $type
     * @param  string  $version
     * @param  Option<string>  $text  of a text
     * @param  Option<string>  $media  the type of a picture, such as image/png
     * @param  Option<string>  $content  a picture in base64
     */
    public function __construct(
        public readonly ProjectFileType $type,
        public readonly string $version,
        public readonly Option $text = new None(),
        public readonly Option $media = new None(),
        public readonly Option $content = new None(),
    ) {}
}
