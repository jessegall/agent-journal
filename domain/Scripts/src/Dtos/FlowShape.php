<?php

declare(strict_types=1);

namespace Domain\Scripts\Dtos;

use Spatie\LaravelData\Dto;

/**
 * @deprecated
 */
final class FlowShape extends Dto
{
    /**
     * @param  list<string>  $ports
     */
    private function __construct(public readonly array $ports) {}

    /**
     * @param  list<string>  $ports
     */
    public static function action(array $ports): self
    {
        return new self($ports);
    }

    /**
     * @param  list<string>  $ports
     */
    public static function branch(array $ports): self
    {
        return new self($ports);
    }
}
