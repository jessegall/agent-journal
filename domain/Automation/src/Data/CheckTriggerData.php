<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Attributes\RecordReferenceText;
use App\Engine\Records\RecordReference;
use Domain\Automation\Enums\TriggerType;
use Override;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Attributes\Validation\Regex;
use Spatie\LaravelData\Attributes\Validation\Required;

/**
 * A command that checks a folder on an interval, or only when requested.
 */
final class CheckTriggerData extends TriggerData
{
    public function __construct(
        #[RecordReferenceText]
        public readonly string $target,
        #[Required]
        #[Max(4000)]
        #[Regex('/^[^\x00]*$/D')]
        public readonly string $command,
        #[Min(0)]
        #[Max(525600)]
        public readonly int $everyMinutes = 0,
        #[Max(600)]
        public readonly string $explanation = '',
    ) {
        parent::__construct(TriggerType::Check);
    }

    /**
     * {@inheritDoc}
     *
     * @return Option<self>
     */
    #[Override]
    public function check(): Option
    {
        return new Some($this);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function listLabel(array $names, array $events = []): string
    {
        return __('automation.check.label');
    }

    /**
     * Where the command runs.
     */
    public function targetReference(): RecordReference
    {
        return RecordReference::fromText($this->target);
    }

    /**
     * The default name derived from a check's command.
     */
    public function defaultTitle(): string
    {
        return self::titleOf($this->command);
    }

    /**
     * A check's fallback title, with room for the translated words around it.
     */
    public static function titleOf(string $text): string
    {
        $command = str($text)->squish()->limit(100)->toString();

        return __('automation.check.default_title', ['command' => $command]);
    }

    /**
     * Whether the same command still runs in the same folder.
     */
    public function hasSameCommand(self $other): bool
    {
        return $this->target === $other->target && $this->command === $other->command;
    }
}
