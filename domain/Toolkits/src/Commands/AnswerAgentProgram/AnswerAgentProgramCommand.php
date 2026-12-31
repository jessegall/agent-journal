<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\AnswerAgentProgram;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Toolkits\Models\ToolkitImage;

/**
 * Says what came of the build of an image made to give an agent a program, once it ended.
 *
 * @extends Command<null>
 */
final readonly class AnswerAgentProgramCommand extends Command
{
    /**
     * @param  string  $imageId
     * @param  Option<string>  $failure  why the build cannot happen at all; none to go by the image's own status
     */
    public function __construct(
        #[Target(ToolkitImage::class)]
        public string $imageId,
        public Option $failure = new None(),
    ) {}
}
