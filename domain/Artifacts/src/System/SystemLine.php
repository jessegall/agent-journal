<?php

declare(strict_types=1);

namespace Domain\Artifacts\System;

/**
 * One line of what a zip of a design system holds: its title and its description.
 */
final readonly class SystemLine
{
    /**
     * @param  string  $title
     * @param  string  $detail
     * @param  string  $note  a few words beside it, empty for none
     */
    public function __construct(public string $title, public string $detail, public string $note = '') {}

    /**
     * The line of the key in the language file of artifacts, with its values.
     *
     * @param  string  $key
     * @param  string  $detail
     * @param  string  $note
     * @return self
     */
    public static function of(string $key, string $detail, string $note = ''): self
    {
        return new self(__("artifacts.zip.{$key}"), $detail, $note);
    }
}
