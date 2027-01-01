<?php

declare(strict_types=1);

namespace Domain\Questions\Dto;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Questions\Enums\ShownType;

/**
 * A record that can be shown: how it is drawn, and the size of a picture.
 */
final readonly class ShownRecord
{
    /**
     * @param  ShownType  $type
     * @param  Option<int>  $width
     * @param  Option<int>  $height
     * @param  Option<string>  $address  the page that opens it; none for a file, which the question itself sends
     * @param  Option<int>  $revision  the version that is shown, for a record that keeps versions
     */
    public function __construct(
        public ShownType $type,
        public Option $width = new None(),
        public Option $height = new None(),
        public Option $address = new None(),
        public Option $revision = new None(),
    ) {}
}
