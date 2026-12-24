<?php

declare(strict_types=1);

namespace App\Engine\Help;

use App\Engine\Options\Option;

/**
 * A part of a help page: what stands above its first heading, or one heading with the text below it.
 */
final readonly class HelpSection
{
    /**
     * The part between brackets of a Markdown link, which a reader does not see.
     */
    private const string LINK_TARGET = '/(?<=\])\([^)\s]*\)/';

    /**
     * @param  int  $number  which heading of the page it is, 0 for the text above the first
     * @param  Option<string>  $heading  none for the text above the first heading
     * @param  string  $text
     */
    public function __construct(public int $number, public Option $heading, public string $text) {}

    /**
     * What a reader sees of it: its heading and its text, without the addresses of its links.
     */
    public function words(): string
    {
        $heading = $this->heading->getOrElse('');

        return $heading."\n".preg_replace(self::LINK_TARGET, '', $this->text);
    }
}
