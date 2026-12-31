<?php

declare(strict_types=1);

namespace App\Engine\Triggers;

use App\Engine\Triggers\Attributes\TriggerInput;
use App\Engine\Triggers\Data\TriggerChoiceData;
use App\Engine\Triggers\Data\TriggerFormData;
use App\Engine\Triggers\Data\TriggerInputData;
use Closure;
use Illuminate\Container\Container;
use Spatie\LaravelData\Support\DataConfig;
use Spatie\LaravelData\Support\DataProperty;

/**
 * Reads the form of each installed trigger from the class of its condition.
 */
final readonly class TriggerFormReader
{
    public function __construct(private TriggerRegistry $triggers, private DataConfig $config) {}

    /**
     * The forms of what can happen to an agent, with everything that can be chosen.
     *
     * @return list<TriggerFormData>
     */
    public function all(): array
    {
        return $this->formsWith(self::choicesOf(...));
    }

    /**
     * The forms without the choices that are records of the one choosing.
     *
     * @return list<TriggerFormData>
     */
    public function shapes(): array
    {
        return $this->formsWith(self::fixedChoicesOf(...));
    }

    /**
     * The forms, each field with the choices the reader gives for it.
     *
     * @param  Closure(TriggerInput): list<TriggerChoiceData>  $choices
     * @return list<TriggerFormData>
     */
    private function formsWith(Closure $choices): array
    {
        return array_map($this->formOf(?, $choices), $this->triggers->agentKeys());
    }

    /**
     * The form of the installed trigger of the key.
     *
     * @param  string  $key
     * @param  Closure(TriggerInput): list<TriggerChoiceData>  $choices
     * @return TriggerFormData
     */
    private function formOf(string $key, Closure $choices): TriggerFormData
    {
        $definition = $this->triggers->definitionOf($key);
        $properties = $this->config->getDataClass($definition->condition)->properties;

        $inputs = $properties
            ->filter(static fn (DataProperty $property): bool => $property->attributes->has(TriggerInput::class))
            ->map(self::inputOf(?, $choices))
            ->values()
            ->all();

        return new TriggerFormData($key, __($definition->label), __($definition->group), $definition->icon, $inputs);
    }

    /**
     * The field of one property of a condition.
     *
     * @param  DataProperty  $property
     * @param  Closure(TriggerInput): list<TriggerChoiceData>  $choices
     * @return TriggerInputData
     */
    private static function inputOf(DataProperty $property, Closure $choices): TriggerInputData
    {
        $input = $property->attributes->first(TriggerInput::class);

        return new TriggerInputData(
            $property->name,
            __($input->label),
            $input->type,
            $input->isList,
            ! $property->hasDefaultValue,
            $input->isCode,
            $input->isDotted,
            $input->hasPlurals,
            $input->isExample,
            $choices($input),
            __($input->about->getOrElse($input->label)),
            $input->dependsOn,
        );
    }

    /**
     * The choices of the field.
     *
     * @param  TriggerInput  $input
     * @return list<TriggerChoiceData>
     */
    private static function choicesOf(TriggerInput $input): array
    {
        foreach ($input->choices as $choices) {
            return Container::getInstance()->make($choices)->choices();
        }

        return [];
    }

    /**
     * The choices of the field that are the same for everyone.
     *
     * @param  TriggerInput  $input
     * @return list<TriggerChoiceData>
     */
    private static function fixedChoicesOf(TriggerInput $input): array
    {
        if ($input->isRecord) {
            return [];
        }

        return self::choicesOf($input);
    }
}
