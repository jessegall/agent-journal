<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Drivers\Accounts\Data\UsageLimitData;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * How much of something is used, in percent, with its label, such as the free room of a disk, and when it starts again for
 * something that does.
 */
#[TypeScript]
final class UsageData extends JournalData
{
    /**
     * The minutes of an hour.
     */
    private const int HOUR = 60;

    /**
     * The minutes of a day.
     */
    private const int DAY = 24 * self::HOUR;

    public function __construct(
        public readonly string $label,
        public readonly int $percent,
        public readonly CarbonImmutable|Optional $resetsAt = new Optional(),
    ) {}

    /**
     * The bar of an agent's context filled to this percent of its window.
     */
    public static function ofContext(int $percent): self
    {
        return self::from([
            'label' => __('core.usage.context'),
            'percent' => $percent,
        ]);
    }

    /**
     * The bar of one limit of a subscription; nothing is used of one that started again since its report.
     */
    public static function fromUsageLimitData(UsageLimitData $limit): self
    {
        $label = $limit->model->getOrCall(static fn (): string => self::windowLabel($limit->windowMinutes));

        if ($limit->isOver()) {
            return new self($label, 0);
        }

        return new self($label, $limit->usedPercent, $limit->resetsAt);
    }

    /**
     * The window of a limit in words, such as 5 hours or 7 days.
     */
    private static function windowLabel(int $minutes): string
    {
        if ($minutes < self::DAY) {
            return trans_choice('core.usage.hours', intdiv($minutes, self::HOUR));
        }

        return trans_choice('core.usage.days', intdiv($minutes, self::DAY));
    }
}
