<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Engine\Data\JournalData;
use App\Http\Data\PageActionData;
use Domain\Toolkits\Commands\RetryToolkitBuild\RetryToolkitBuildCommand;
use Domain\Toolkits\Dto\ImageBuild;
use Domain\Toolkits\Enums\BuildStatus;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What can be done about an image that is not whole: build it again, or go back to the Save before, and what went wrong.
 */
#[TypeScript]
final class ImageRepairData extends JournalData
{
    /**
     * @param  PageActionData  $retry  builds it again, at the version of the build it was asked at
     * @param  int|Optional  $previousSave  the number of the Save before, when the image could not be built at all
     * @param  string  $output  empty when nothing was printed
     */
    public function __construct(
        public readonly PageActionData $retry,
        public readonly int|Optional $previousSave,
        public readonly string $output,
    ) {}

    /**
     * What can be done about the build that ended without the whole image, of the Save with the number.
     */
    public static function forBuild(ImageBuild $build, int $appliedVersion): self
    {
        $values = [
            'version' => $build->version,
            'notice' => __('toolkits.image.retried'),
        ];

        $retry = PageActionData::ofCommand(
            __('toolkits.image.retry'),
            RetryToolkitBuildCommand::class,
            $build->id,
            $values,
        );

        $hasNothing = $build->status->is(BuildStatus::Failed) && $appliedVersion > 1;
        $previousSave = $hasNothing ? $appliedVersion - 1 : Optional::create();

        return new self($retry, $previousSave, $build->problem->get());
    }
}
