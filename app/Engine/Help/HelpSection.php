<?php

declare(strict_types=1);

namespace App\Engine\Help;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Parsing\MatchRemover;

/**
 * A part of a help page: what stands above its first heading, or one heading with the text below it.
 */
final readonly class HelpSection
{
    /**
     * What a reader does not read as words: the code examples, the mark of a note and the tags of a part that folds.
     */
    private const string UNREAD = '%^(```|~~~).*?^\1\h*$|\[!NOTE\]|</?(?:details|summary)>%ms';

    /**
     * A link with its words apart from its address.
     */
    private const string LINK = '/\[([^\]]*)\]\([^)\s]*\)/';

    /**
     * @param  int  $number  which heading of the page it is, 0 for the text above the first
     * @param  string  $text
     * @param  Option<string>  $heading  none for the text above the first heading
     */
    public function __construct(public int $number, public string $text, public Option $heading = new None()) {}

    /**
     * The words of its heading and its text, as somebody searches them.
     */
    public function words(): string
    {
        return implode("\n", [...$this->heading, $this->prose()]);
    }

    /**
     * Its text as Markdown with only what is read as words.
     */
    public function prose(): string
    {
        return (string) preg_replace(self::LINK, '$1', MatchRemover::remove(self::UNREAD, $this->text));
    }
}
