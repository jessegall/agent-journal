<?php

declare(strict_types=1);

namespace App\Engine\Triggers\Attributes;

use App\Engine\Options\Option;
use App\Engine\Options\None;
use App\Engine\Triggers\Contracts\TriggerChoices;
use App\Engine\Triggers\Enums\TriggerInputType;
use Attribute;

/**
 * Says how a user and an agent give one value of a condition.
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
final readonly class TriggerInput
{
    /**
     * @param  string  $label  a key of a language file
     * @param  TriggerInputType  $type
     * @param  bool  $isCode  whether the value is written as code
     * @param  bool  $isDotted  whether each value starts with a dot
     * @param  bool  $hasPlurals  whether each value counts in its plural too
     * @param  bool  $isExample  whether the value is part of the example of the condition
     * @param  bool  $isList  whether it holds several values
     * @param  bool  $isRecord  whether the choices are records of the one choosing, which no tool names one by one
     * @param  Option<class-string<TriggerChoices>>  $choices  what a choice offers
     * @param  Option<string>  $dependsOn  the field whose value narrows the choices
     * @param  Option<string>  $about  a key of a language file that says what an agent gives; the label when left out
     */
    public function __construct(
        public string $label,
        public TriggerInputType $type,
        public bool $isCode = false,
        public bool $isDotted = false,
        public bool $hasPlurals = false,
        public bool $isExample = false,
        public bool $isList = false,
        public bool $isRecord = false,
        public Option $choices = new None(),
        public Option $dependsOn = new None(),
        public Option $about = new None(),
    ) {}
}
