<?php

declare(strict_types=1);

namespace Domain\Metrics\Mcp;

use App\Engine\Options\Option;
use Carbon\CarbonImmutable;
use Domain\Metrics\Dto\MetricSelection;
use Domain\Metrics\Exceptions\MetricRefused;
use Domain\Metrics\Support\MetricMoment;

/**
 * Reads which numbers a call of the read tool asks for.
 */
final readonly class MetricSelectionReader
{
    public function __construct(private MetricLabelReader $labels) {}

    /**
     * The selection of the arguments.
     */
    public function read(MetricArguments $arguments): MetricSelection
    {
        return new MetricSelection(
            $this->labels->read($arguments->value('labels')->getOrElse([]), $this->readPrompt()),
            $this->momentAt($arguments, 'from'),
            $this->momentAt($arguments, 'until'),
        );
    }

    /**
     * The moment the argument writes; none when it was left out.
     *
     * @param  MetricArguments  $arguments
     * @param  string  $name
     * @return Option<CarbonImmutable>
     */
    private function momentAt(MetricArguments $arguments, string $name): Option
    {
        return $arguments->words($name)->map(static fn (string $words): CarbonImmutable => MetricMoment::written($words)
            ->getOrThrow(MetricRefused::because('bad_period', ['field' => $name])));
    }

    /**
     * The words a refusal calls what is read by.
     */
    private function readPrompt(): string
    {
        return __('metrics.prompts.read');
    }
}
