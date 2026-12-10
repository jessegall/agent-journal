<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Attributes;

use Attribute;

/**
 * A field of a form request's value that arrives URL-encoded in a header instead of the form, such as the palette's
 * searched words, which never reach the address or the request log.
 *
 * @deprecated
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
final readonly class FromEncodedHeader
{
    public function __construct(public string $header) {}
}
