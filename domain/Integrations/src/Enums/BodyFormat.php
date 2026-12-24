<?php

declare(strict_types=1);

namespace Domain\Integrations\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;

/**
 * How the body of a request is written: not at all, as JSON, or as a form.
 */
enum BodyFormat: string
{
    use ComparesSelf;

    case None = 'none';
    case Json = 'json';
    case Form = 'form';

    /**
     * How a request and a spec name the format; none for a request without a body.
     *
     * @return Option<string>
     */
    public function mediaType(): Option
    {
        return match ($this) {
            self::None => new None(),
            self::Json => new Some('application/json'),
            self::Form => new Some('application/x-www-form-urlencoded'),
        };
    }
}
