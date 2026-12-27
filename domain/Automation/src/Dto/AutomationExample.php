<?php

declare(strict_types=1);

namespace Domain\Automation\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;
use App\Enums\Icon;
use Domain\Automation\Actions\SendMessage;
use Domain\Automation\Enums\ExampleTab;
use Domain\Automation\Enums\ExampleTone;

/**
 * An automation someone can start from: how its card looks, and what its draft is filled in with. Its texts stand in the
 * language files under its key.
 */
final class AutomationExample extends JournalDto
{
    /**
     * @param  string  $key
     * @param  int  $position  where its card stands among the others, the lowest first
     * @param  string  $words  the group of its texts in the language file of its domain
     * @param  Icon  $icon
     * @param  ExampleTone  $tone
     * @param  list<ExampleTab>  $tabs
     * @param  ExampleTrigger  $trigger  when it runs
     * @param  list<string>  $texts  the fields of the action that have a text of the example
     * @param  string  $actionKey  what it does; writes a message in the chat when left out
     * @param  list<string>  $services  the names of the integrations it uses
     * @param  Icon  $serviceIcon  the icon of the first of them
     */
    public function __construct(
        public readonly string $key,
        public readonly int $position,
        public readonly string $words,
        public readonly Icon $icon,
        public readonly ExampleTone $tone,
        public readonly array $tabs,
        public readonly ExampleTrigger $trigger,
        public readonly array $texts,
        public readonly string $actionKey = SendMessage::KEY,
        public readonly array $services = [],
        public readonly Icon $serviceIcon = Icon::Connections,
    ) {}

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
        return __("{$this->words}.{$field}");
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
