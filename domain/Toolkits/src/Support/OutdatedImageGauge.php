<?php

declare(strict_types=1);

namespace Domain\Toolkits\Support;

use App\Engine\Health\Contracts\HealthGauge;
use App\Engine\Health\Data\HealthCauseData;
use App\Engine\Health\Dto\HealthReading;
use App\Engine\Health\Enums\HealthMeasure;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Toolkits\Enums\ImageStatus;
use Domain\Toolkits\Models\ToolkitImage;
use Override;

/**
 * Reads which images an install or update could not build and still need a new build.
 */
final readonly class OutdatedImageGauge implements HealthGauge
{
    /**
     * No image is to need a new build.
     */
    private const int LIMIT = 0;

    public function __construct(private OutdatedImages $outdated) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(): Option
    {
        $causes = $this->causes();

        return new Some(new HealthReading(HealthMeasure::ToolkitImages, count($causes), self::LIMIT, $causes));
    }

    /**
     * A cause for each kept image that still says it failed.
     *
     * @return list<HealthCauseData>
     */
    private function causes(): array
    {
        $ids = $this->outdated->ids();

        if ($ids === []) {
            return [];
        }

        $images = ToolkitImage::query()->whereKey($ids)->withStatus(ImageStatus::Failed)->get();
        $causes = [];

        foreach ($images as $image) {
            $reason = __('toolkits.health.needs_build');
            $href = new Some(route('toolkits.images.show', $image->id));

            $causes[] = HealthCauseData::of($image->name, $reason, href: $href);
        }

        return $causes;
    }
}
