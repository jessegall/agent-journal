<?php

declare(strict_types=1);

namespace App\Engine\Scripting\Attributes;

use Attribute;

/**
 * What a value a script reads holds, by the key of its text, for the writer of a script.
 */
#[Attribute(Attribute::TARGET_PROPERTY)]
final readonly class Help
{
    public function __construct(public string $key) {}

    /**
     * The text the key names.
     */
    public function text(): string
    {
        return __($this->key);
    }
}
