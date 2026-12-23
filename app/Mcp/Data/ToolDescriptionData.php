<?php

declare(strict_types=1);

namespace App\Mcp\Data;

use App\Engine\Data\JournalData;

/**
 * How a tool is described to an agent: what it does, and each of its inputs in a short text.
 */
final class ToolDescriptionData extends JournalData
{
    /**
     * @param  string  $purpose  what the tool does
     * @param  array<string, string>  $inputs  what each input takes, by its path, such as trigger[check].command
     */
    public function __construct(
        public readonly string $purpose,
        public readonly array $inputs,
    ) {}

    /**
     * What is new, gone or different since the older description, a line for each; empty when nothing is.
     *
     * @param  ToolDescriptionData  $older
     * @return list<string>
     */
    public function changesSince(self $older): array
    {
        $purpose = $this->purposeChangeSince($older);
        $inputs = $this->inputChangesSince($older);
        $gone = $this->inputsGoneSince($older);

        return [...$purpose, ...$inputs, ...$gone];
    }

    /**
     * What the tool does now, when that is different.
     *
     * @param  ToolDescriptionData  $older
     * @return list<string>
     */
    private function purposeChangeSince(self $older): array
    {
        if ($this->purpose === $older->purpose) {
            return [];
        }

        return [__('core.mcp.tool_changes.purpose_changed', ['purpose' => $this->purpose])];
    }

    /**
     * The inputs that are new or take something else.
     *
     * @param  ToolDescriptionData  $older
     * @return list<string>
     */
    private function inputChangesSince(self $older): array
    {
        $lines = [];

        foreach (array_diff_assoc($this->inputs, $older->inputs) as $path => $text) {
            $isKnown = array_key_exists($path, $older->inputs);
            $key = $isKnown ? 'core.mcp.tool_changes.input_changed' : 'core.mcp.tool_changes.input_new';

            $lines[] = __($key, [
                'input' => $path,
                'text' => $text,
            ]);
        }

        return $lines;
    }

    /**
     * The inputs the tool no longer has.
     *
     * @param  ToolDescriptionData  $older
     * @return list<string>
     */
    private function inputsGoneSince(self $older): array
    {
        $gone = array_diff_key($older->inputs, $this->inputs);

        return array_map(
            static fn (string $path): string => __('core.mcp.tool_changes.input_gone', ['input' => $path]),
            array_keys($gone),
        );
    }
}
