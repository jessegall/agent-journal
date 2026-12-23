<?php

declare(strict_types=1);

namespace Domain\Plugins\Dto;

use App\Engine\Options\Option;
use Domain\Plugins\Enums\PluginSettingType;
use Domain\Plugins\Exceptions\PluginRefused;
use Domain\Plugins\Support\PluginPackage;

/**
 * One setting a release declares: its type, its default and, for a choice, the values it allows. It answers whether a
 * value fits it, so a project's settings are checked against the release it uses.
 */
final readonly class PluginSettingField
{
    /**
     * The most characters a text setting may hold.
     */
    public const int TEXT_LIMIT = 200;

    /**
     * The most patterns a paths setting may hold.
     */
    public const int PATHS_LIMIT = 50;

    /**
     * The shape of a setting's key.
     */
    private const string KEY_PATTERN = '/^[a-z][a-z0-9_]{0,63}$/';

    /**
     * @param  string  $key
     * @param  PluginSettingType  $type
     * @param  mixed  $default
     * @param  list<string>  $choices  the values a choice allows; empty for any other type
     */
    private function __construct(
        public string $key,
        public PluginSettingType $type,
        public mixed $default,
        public array $choices,
    ) {}

    /**
     * The field as a manifest declares it under the key; refused for an unknown type or a default that does not fit.
     */
    public static function declared(string $key, mixed $declaration): self
    {
        $fields = is_array($declaration) ? $declaration : [];
        $choices = array_values(array_filter((array) ($fields['choices'] ?? []), is_string(...)));
        $isDeclared = preg_match(self::KEY_PATTERN, $key) === 1 && array_key_exists('default', $fields);

        $type = Option::fromValue(PluginSettingType::tryFrom((string) ($fields['type'] ?? '')))
            ->filter(static fn (): bool => $isDeclared)
            ->getOrCall(static fn (): never => throw PluginRefused::invalidSetting($key));

        $field = new self($key, $type, $fields['default'], $choices);

        if (! $field->accepts($field->default)) {
            throw PluginRefused::invalidSetting($key);
        }

        return $field;
    }

    /**
     * Whether the value fits the field.
     */
    public function accepts(mixed $value): bool
    {
        return match ($this->type) {
            PluginSettingType::Flag => is_bool($value),
            PluginSettingType::Text => is_string($value) && mb_strlen($value) <= self::TEXT_LIMIT,
            PluginSettingType::Number => is_int($value),
            PluginSettingType::Choice => in_array($value, $this->choices, true),
            PluginSettingType::Paths => self::isPathList($value),
        };
    }

    /**
     * Whether the value is a short list of file patterns that stay inside the project.
     */
    public static function isPathList(mixed $value): bool
    {
        if (! is_array($value) || ! array_is_list($value) || count($value) > self::PATHS_LIMIT) {
            return false;
        }

        foreach ($value as $pattern) {
            if (! is_string($pattern) || ! PluginPackage::isSafe($pattern)) {
                return false;
            }
        }

        return true;
    }
}
