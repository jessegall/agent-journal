<?php

declare(strict_types=1);

namespace Domain\Metrics\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * Thrown when a metric cannot be saved, changed or read; its one sentence says what to send instead.
 */
final class MetricRefused extends DomainRefusal
{
    /**
     * The refusal written under the key of the domain's prompts.
     *
     * @param  string  $key
     * @param  array<string, string|int>  $values
     * @return self
     */
    public static function because(string $key, array $values = []): self
    {
        return new self("metric.{$key}", __("metrics.prompts.refused.{$key}", $values));
    }

    /**
     * The words a refusal calls a point of a batch by, counted from one.
     */
    public static function placePrompt(int $number): string
    {
        return __('metrics.prompts.place', ['number' => $number]);
    }

    /**
     * The refusal shown to a user who typed on a page, under the key of the domain's words.
     */
    public static function typed(string $key): self
    {
        return new self("metric.{$key}", __("metrics.refused.{$key}"));
    }

    /**
     * The refusal for deleting a project with metrics while no user chose where they go.
     */
    public static function projectInUse(int $count): self
    {
        return new self('metric.project_in_use', trans_choice('metrics.refused.project_in_use', $count));
    }
}
