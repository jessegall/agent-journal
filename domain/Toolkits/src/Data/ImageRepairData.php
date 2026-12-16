<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Engine\Data\JournalData;
use App\Http\Actions\ReaderActionAddress;
use Domain\Toolkits\Commands\RetryToolkitBuild\RetryToolkitBuildCommand;
use Domain\Toolkits\Enums\BuildStatus;
use Domain\Toolkits\Models\ToolkitBuild;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What can be done about an image that is not whole: build it again, or go back to the Save before, and what went wrong.
 */
#[TypeScript]
final class ImageRepairData extends JournalData
{
    /**
     * @param  string  $retryHref
     * @param  int  $version  the version of the build the retry is asked at
     * @param  int|Optional  $earlierSave  the number of the Save before, when the image could not be built at all
     * @param  string  $output  empty when nothing was printed
     */
    public function __construct(
        public readonly string $retryHref,
        public readonly int $version,
        public readonly int|Optional $earlierSave,
        public readonly string $output,
    ) {}

    /**
     * What can be done about the build that ended without the whole image.
     */
    public static function ofBuild(ToolkitBuild $build): self
    {
        $retryHref = ReaderActionAddress::of(RetryToolkitBuildCommand::class, $build->id, [
            'notice' => __('toolkits.image.retried'),
        ]);

        $hasNothing = $build->status->is(BuildStatus::Failed) && $build->choice_version > 1;
        $earlierSave = $hasNothing ? $build->choice_version - 1 : Optional::create();

        return new self($retryHref, $build->version, $earlierSave, $build->problemText());
    }
}
