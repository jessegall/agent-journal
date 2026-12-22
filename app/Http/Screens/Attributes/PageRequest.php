<?php

declare(strict_types=1);

namespace App\Http\Screens\Attributes;

use Attribute;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The request of the page, which no other page or controller has. It extends the base request of its address, and whoever
 * asks for that base while the page is open is handed this one.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class PageRequest
{
    /**
     * @param  class-string<FormRequest>  $class
     */
    public function __construct(public string $class) {}
}
