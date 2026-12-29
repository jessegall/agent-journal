<?php

declare(strict_types=1);

namespace Domain\Artifacts\System;

use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * One line of what a zip of a design system holds: its title and its description.
 */
final readonly class SystemLine
{
    /**
     * @param  string  $title
     * @param  string  $detail
     * @param  Option<string>  $note  a few words beside it
     */
    public function __construct(public string $title, public string $detail, public Option $note = new None()) {}

    /**
     * The line of the key in the language file of artifacts, with its values.
     *
     * @param  string  $key
     * @param  string  $detail
     * @param  Option<string>  $note
     * @return self
     */
    public static function of(string $key, string $detail, Option $note = new None()): self
    {
        return new self(__("artifacts.zip.{$key}"), $detail, $note);
    }
}
