<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Options\Some;
use App\Engine\Records\Exceptions\SharedPageRefused;
use App\Engine\Records\SharedPage;
use Dom\HTMLDocument;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\HtmlString;
use League\CommonMark\Util\HtmlElement;
use Stringable;

/**
 * Writes the one file a reader of a public link gets from the texts of a record.
 */
final readonly class SharedPageWriter
{
    /**
     * The most bytes a shared file holds.
     */
    public const int BYTE_LIMIT = 5 * 1024 * 1024;

    private const string TEMPLATE = 'shared-page/page.html';

    private const string STYLE = 'shared-page/page.css';

    public function __construct(private Filesystem $files, private Repository $config) {}

    /**
     * The file of the page, with what was left out; refused when it is too large or holds what a reader must not get.
     *
     * @param  SharedPage  $page
     * @param  list<string>  $hosts  the hosts the journal is opened at
     * @param  list<string>  $names  the names of users and agents the texts mention
     * @return SharedPageFile
     *
     * @throws SharedPageRefused
     */
    public function write(SharedPage $page, array $hosts, array $names = []): SharedPageFile
    {
        $text = new SharedText($hosts, $names);
        $title = $text->plain($page->title);
        $summary = $page->summary->map($text->plain(...))->map($this->summaryOf(...))->getOrElse(new HtmlString());
        $body = $page->body->map($text->htmlOf(?, new Some($title)))->getOrElse(new HtmlString());
        $outline = $this->outlineOf($text->headings());

        $heading = new HtmlElement('h1', [], e($title));

        $this->assertReadable($outline.$heading.$summary.$body, $hosts);

        $html = strtr($this->files->get(resource_path(self::TEMPLATE)), [
            '{{language}}' => e($this->config->get('app.locale')),
            '{{title}}' => e($title),
            '{{style}}' => $this->files->get(resource_path(self::STYLE)),
            '{{outline}}' => $outline,
            '{{summary}}' => $summary,
            '{{body}}' => $body,
        ]);

        if (strlen($html) > self::BYTE_LIMIT) {
            throw SharedPageRefused::tooLarge();
        }

        return new SharedPageFile(
            $html,
            $title,
            $this->wordsOf($html),
            $text->hiddenCount(),
            $text->imageCount(),
            $text->attachmentCount(),
            $text->journalLinkCount(),
            $text->htmlBlockCount(),
        );
    }

    /**
     * Every word the file shows, a block to a line, with each run of spaces and of empty lines shortened.
     */
    private function wordsOf(string $html): string
    {
        $blocks = (string) preg_replace('~</(?:h[1-6]|li|p|pre|td|th|tr)>~', "$0\n", $html);
        $words = HTMLDocument::createFromString($blocks, LIBXML_NOERROR)->body->textContent;
        $spaced = (string) preg_replace('/[ \t]+/', ' ', $words);

        return trim((string) preg_replace('/(?: ?\n){2,} ?/', "\n\n", $spaced));
    }

    /**
     * Refuses a part of a page a reader must not get.
     *
     * @param  string  $part
     * @param  list<string>  $hosts
     * @return void
     */
    private function assertReadable(string $part, array $hosts): void
    {
        if (strlen($part) > self::BYTE_LIMIT) {
            throw SharedPageRefused::tooLarge();
        }

        if (! SharedPageCheck::passes($part, $hosts)) {
            throw SharedPageRefused::unsafe();
        }
    }

    /**
     * The summary as a paragraph under the title.
     */
    private function summaryOf(string $summary): Stringable
    {
        return new HtmlElement('p', ['class' => 'summary'], e($summary));
    }

    /**
     * The links to the headings; empty for a text with fewer than two.
     *
     * @param  list<array{level: int, id: string, words: string}>  $headings
     * @return Stringable
     */
    private function outlineOf(array $headings): Stringable
    {
        if (count($headings) < 2) {
            return new HtmlString();
        }

        $lines = array_map($this->lineOf(...), $headings);
        $list = new HtmlElement('ul', ['class' => 'outline'], $lines);

        return new HtmlElement('nav', [], $list);
    }

    /**
     * One heading as a link to it, set further in below the second level.
     *
     * @param  array{level: int, id: string, words: string}  $heading
     * @return HtmlElement
     */
    private function lineOf(array $heading): HtmlElement
    {
        $attributes = $heading['level'] > 2 ? ['class' => 'deeper'] : [];
        $link = new HtmlElement('a', ['href' => "#{$heading['id']}"], e($heading['words']));

        return new HtmlElement('li', $attributes, $link);
    }
}
