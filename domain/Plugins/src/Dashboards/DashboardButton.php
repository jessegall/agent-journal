<?php

declare(strict_types=1);

namespace Domain\Plugins\Dashboards;

use App\Engine\Attributes\RawData;
use App\Engine\Options\Option;

/**
 * A button of a dashboard: the tool of the same plugin it runs, with the fields the dashboard gives.
 */
final readonly class DashboardButton
{
    /**
     * @param  string  $label
     * @param  string  $tool  the id of the tool within the plugin
     * @param  array<string, mixed>  $fields
     */
    private function __construct(
        public string $label,
        public string $tool,
        #[RawData('the fields of a button as the plugin wrote them')]
        public array $fields,
    ) {}

    /**
     * The button in a block as it is stored.
     *
     * @param  array<string, mixed>  $block
     * @return self
     */
    public static function ofBlock(array $block): self
    {
        return new self($block['label'], $block['tool'], Option::fromArraysValue($block, 'fields')->getOrElse([]));
    }

    /**
     * What is the same for two buttons that run the same tool with the same fields, by which a page names it.
     */
    public function key(): string
    {
        return hash('sha256', (string) json_encode([$this->tool, $this->fields]));
    }
}
