<?php

declare(strict_types=1);

namespace App\Agents;

use App\Actors\Contracts\AgentTextRenderer;
use App\Actors\Exceptions\AgentTextUnknown;
use App\Actors\Exceptions\AgentTextValuesMismatch;
use App\Agents\Data\AgentText;
use Illuminate\Contracts\Translation\Translator;

/**
 * Writes an agent text out in words where it reaches an agent's context: an unknown key or a value missing or left
 * over fails, so no text reaches an agent half written.
 */
final readonly class TranslatorAgentTextRenderer implements AgentTextRenderer
{
    private const string PLACEHOLDER = '/\{([a-z_]+)\}/';

    public function __construct(private Translator $translator) {}

    public function render(AgentText|string $keyOrText): string
    {
        $text = AgentText::ofKeyOrText($keyOrText);
        $registered = $this->registered($text->key);

        $this->assertValuesMatch($text, $registered);

        $replacements = [];

        foreach ($text->values as $name => $value) {
            $replacements['{'.$name.'}'] = $this->renderedValue($value);
        }

        return strtr($registered, $replacements);
    }

    /**
     * @throws AgentTextUnknown
     */
    private function registered(string $key): string
    {
        [$owner, $name] = explode('.', $key, 2) + [1 => ''];
        $line = $owner === 'core' ? "agent.{$name}" : "{$owner}::agent.{$name}";
        $registered = $this->translator->get($line);

        if (is_string($registered) && $registered !== $line) {
            return $registered;
        }

        throw AgentTextUnknown::forKey($key);
    }

    private function renderedValue(AgentText|int|string $value): string
    {
        if (! $value instanceof AgentText) {
            return (string) $value;
        }

        return $this->render($value);
    }

    private function assertValuesMatch(AgentText $text, string $registered): void
    {
        preg_match_all(self::PLACEHOLDER, $registered, $placeholders);
        $declared = array_values(array_unique($placeholders[1]));
        $given = array_keys($text->values);
        sort($declared);
        sort($given);

        if ($declared !== $given) {
            throw AgentTextValuesMismatch::forKey($text->key, $declared, $given);
        }
    }
}
