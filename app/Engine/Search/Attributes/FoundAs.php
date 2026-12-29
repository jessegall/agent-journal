<?php

declare(strict_types=1);

namespace App\Engine\Search\Attributes;

use App\Engine\Data\ExtensionIcon;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Enums\Icon;
use Attribute;

/**
 * The icon and the word a search shows with a record of the model, such as a task.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class FoundAs
{
    /**
     * @param  Icon|ExtensionIcon  $icon
     * @param  string  $word  the text that names one record
     * @param  Option<string>  $partWord  the text that names a hit held only by a part, such as a message of a chat
     */
    public function __construct(
        public Icon|ExtensionIcon $icon,
        public string $word,
        public Option $partWord = new None(),
    ) {}
}
