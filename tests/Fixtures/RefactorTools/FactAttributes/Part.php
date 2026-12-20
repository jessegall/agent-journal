<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\FactAttributes;

use Attribute;

/**
 * Says what part of a lamp the class is.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class Part
{
    /**
     * @var list<string>
     */
    public array $places;

    public function __construct(public string $title, string $firstPlace, string $secondPlace, public bool $isLoose = false)
    {
        $this->places = [$firstPlace, $secondPlace];
    }
}
