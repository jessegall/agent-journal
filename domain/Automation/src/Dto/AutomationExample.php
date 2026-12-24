<?php

declare(strict_types=1);

namespace Domain\Automation\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;
use App\Enums\Icon;
use Domain\Automation\Enums\ExampleTab;
use Domain\Automation\Enums\ExampleTone;
use Domain\Automation\Enums\TriggerType;

/**
 * An automation someone can start from: how its card looks, and what its draft is filled in with. Its texts stand in the
 * language files under its key.
 */
final class AutomationExample extends JournalDto
{
    /**
     * @param  string  $key
     * @param  Icon  $icon
     * @param  ExampleTone  $tone
     * @param  list<ExampleTab>  $tabs
     * @param  array<string, mixed>  $trigger  the fields of when it runs
     * @param  string  $actionKey
     * @param  list<string>  $texts  the fields of the action that have a text of the example
     * @param  list<string>  $services  the names of the integrations it uses
     */
    public function __construct(
        public readonly string $key,
        public readonly Icon $icon,
        public readonly ExampleTone $tone,
        public readonly array $tabs,
        public readonly array $trigger,
        public readonly string $actionKey,
        public readonly array $texts,
        public readonly array $services = [],
    ) {}

    /**
     * What it waits for.
     */
    public function triggerType(): TriggerType
    {
        return TriggerType::from($this->trigger['type']);
    }

    /**
     * The integration its card names: the first one it uses.
     *
     * @return Option<string>
     */
    public function shownService(): Option
    {
        return Option::fromArraysValue($this->services, 0);
    }

    /**
     * One of its texts, such as its name.
     */
    public function text(string $field): string
    {
        return __("automation.example.{$this->key}.{$field}");
    }

    /**
     * The texts of its action, by the name of the field.
     *
     * @return array<string, string>
     */
    public function input(): array
    {
        return array_map($this->text(...), array_combine($this->texts, $this->texts));
    }
}
