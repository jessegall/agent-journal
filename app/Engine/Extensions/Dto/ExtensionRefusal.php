<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Extensions\Enums\ExtensionRefusalType;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * One reason an extension does not fit, with what it is about when it names something.
 */
final class ExtensionRefusal extends JournalDto
{
    /**
     * @param  ExtensionRefusalType  $type
     * @param  Option<string>  $about
     */
    public function __construct(
        public readonly ExtensionRefusalType $type,
        public readonly Option $about = new None(),
    ) {}

    /**
     * The reason as its column keeps it.
     *
     * @return array{type: string, about: string|null}
     */
    public function stored(): array
    {
        return [
            'type' => $this->type->value,
            'about' => $this->about->getOrElse(null),
        ];
    }

    /**
     * The reason in words.
     */
    public function words(): string
    {
        return $this->type->words($this->about);
    }
}
