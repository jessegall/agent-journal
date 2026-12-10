<?php

declare(strict_types=1);

namespace App\Agents;

use App\Actors\Contracts\AgentTextRenderer;
use App\Actors\Exceptions\AgentTextUnknown;
use App\Actors\Exceptions\AgentTextValuesMismatch;
use App\Agents\Dtos\AgentText;
use Illuminate\Contracts\Translation\Translator;

/**
 * Writes an agent text out in words where it reaches an agent's context: an unknown key or a value missing or left
 * over fails, so no text reaches an agent half written.
 *
 * @deprecated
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

        if ($this->hasRegisteredTranslation($registered, $line)) {
            return $registered;
        }

        throw AgentTextUnknown::forKey($key);
    }

    private function renderedValue(AgentText|int|string $value): string
    {
        if (! $this->isAgentText($value)) {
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

        if ($this->hasDifferentFields($declared, $given)) {
            throw AgentTextValuesMismatch::forKey($text->key, $declared, $given);
        }
    }

    /** @phpstan-assert-if-true AgentText $value */
    private function isAgentText(AgentText|int|string $value): bool
    {
        return $value instanceof AgentText;
    }

    /**
     * @param  array<array-key, mixed>  $declared
     * @param  array<array-key, mixed>  $given
     */
    private function hasDifferentFields(array $declared, array $given): bool
    {
        return $declared !== $given;
    }

    /** @phpstan-assert-if-true =string $registered */
    private function hasRegisteredTranslation(mixed $registered, string $line): bool
    {
        return is_string($registered) && $registered !== $line;
    }
}
