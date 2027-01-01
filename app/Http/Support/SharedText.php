<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Texts\UnseenCharacters;
use League\CommonMark\Extension\CommonMark\Node\Block\FencedCode;
use League\CommonMark\Extension\CommonMark\Node\Block\Heading;
use League\CommonMark\Extension\CommonMark\Node\Block\HtmlBlock;
use League\CommonMark\Extension\CommonMark\Node\Block\IndentedCode;
use League\CommonMark\Extension\CommonMark\Node\Inline\Code;
use League\CommonMark\Extension\CommonMark\Node\Inline\HtmlInline;
use League\CommonMark\Extension\CommonMark\Node\Inline\Image;
use League\CommonMark\Extension\CommonMark\Node\Inline\Link;
use League\CommonMark\Extension\Table\TableCell;
use League\CommonMark\Extension\TaskList\TaskListItemMarker;
use League\CommonMark\Node\Block\Document;
use League\CommonMark\Node\Block\Paragraph;
use League\CommonMark\Node\Inline\Newline;
use League\CommonMark\Node\Inline\Text;
use League\CommonMark\Node\Node;
use League\CommonMark\Node\StringContainerInterface;

/**
 * Cleans the texts of one shared copy and counts what was left out. References are matched by their shape, also in code
 * and for a domain that is off, and are never looked up.
 */
final class SharedText
{
    /**
     * The mark of a task that is done, and of one that is not.
     */
    private const string DONE = '☑';

    private const string OPEN = '☐';

    /**
     * A link as it is written, with its address.
     */
    private const string WRITTEN_LINK = '/\[(?:[^\[\]]|\[[^\[\]]*\])*\]\(\s*<?([^)\s>]*)>?[^)\n]*\)/u';

    /**
     * What may stand between the parts of a name: white space and the marks of Markdown.
     */
    private const string BETWEEN_PARTS = '[\s*_~`]+';

    /**
     * An uploaded file, by its path or its id.
     */
    private const string UPLOAD = '~^(?:upload:|uploads/)|/uploads/~i';

    /**
     * The id of a record where it stands on its own, not inside a longer word such as a hash.
     */
    public const string RECORD_ID = '(?<![0-9a-z])[0-7][0-9a-hjkmnp-tv-z]{25}(?![0-9a-z])';

    private const string SECRET = '/\[\[\s*secret\b[^\]\n]*\]\]/iu';

    private const string RECORD = '/(?:\b[a-z][a-z0-9_-]{0,40}:)?'.self::RECORD_ID.'/iu';

    /**
     * An at sign that is not part of an address or a longer word.
     */
    private const string BEFORE_AT = '(?<![\p{L}\p{N}_@.\/])';

    private const string PERSON = '/'.self::BEFORE_AT.'@[\p{L}\p{N}_](?:[\p{L}\p{N}_.\-]*[\p{L}\p{N}_])?/u';

    private int $hidden = 0;

    private int $images = 0;

    private int $attachments = 0;

    private int $journalLinks = 0;

    private int $htmlBlocks = 0;

    /**
     * @var list<array{level: int, id: string, words: string}>
     */
    private array $headings = [];

    private readonly JournalAddresses $addresses;

    /**
     * The names of users and agents, the longest first, so a name is never cut to a shorter one.
     *
     * @var list<string>
     */
    private readonly array $names;

    /**
     * @param  list<string>  $hosts  the hosts the journal is opened at
     * @param  list<string>  $names  the names of users and agents the texts mention
     */
    public function __construct(array $hosts, array $names = [])
    {
        $this->addresses = new JournalAddresses($hosts);

        usort($names, static fn (string $one, string $other): int => mb_strlen($other) <=> mb_strlen($one));

        $this->names = $names;
    }

    /**
     * A plain text as it may leave the journal.
     */
    public function plain(string $text): string
    {
        $spaced = (string) preg_replace('/[ \t]+/', ' ', $this->withoutUnseen($text));

        return $this->withoutHandles($this->withoutReferences($this->withoutWrittenLinks($spaced)));
    }

    /**
     * Code as it may leave the journal: an at sign stays unless the name of a user or agent follows it.
     */
    private function code(string $code): string
    {
        $trimmed = implode((array) preg_split('/[ \t]+$/m', $this->withoutUnseen($code)));

        return $this->withoutReferences($this->withoutWrittenLinks($trimmed));
    }

    /**
     * The text with a link that stands written out in it treated as a link of the text: its words go when it leads into
     * the journal or to an upload.
     */
    private function withoutWrittenLinks(string $text): string
    {
        return (string) preg_replace_callback(self::WRITTEN_LINK, $this->writtenLink(...), $text);
    }

    /**
     * What stays of one written link.
     *
     * @param  array<int, string>  $found  the whole link and its address
     * @return string
     */
    private function writtenLink(array $found): string
    {
        [$whole, $url] = $found;

        if ($this->isUpload($url)) {
            $this->attachments++;

            // Nothing stands in its place.
            return implode([]);
        }

        if ($this->leadsIntoJournal($url)) {
            $this->journalLinks++;

            return __('core.share.hidden.record');
        }

        return $whole;
    }

    /**
     * A text in Markdown as HTML that may leave the journal: no image, link target, upload or raw HTML, and no words
     * of a link into the journal. A first heading that only repeats the title is left out.
     *
     * @param  string  $markdown
     * @param  Option<string>  $title  the cleaned title the text stands under
     * @return string
     */
    public function htmlOf(string $markdown, Option $title = new None()): string
    {
        $document = SafeMarkdown::sharedDocumentOf($markdown);

        $this->leaveOut($document);
        $this->mergeTexts($document);
        $this->joinSplitNames($document);
        $this->cleanTexts($document);
        $this->joinSplitReferences($document);
        $this->leaveOutRepeatedTitle($document, $title);
        $this->numberHeadings($document);

        return SafeMarkdown::sharedHtmlOf($document);
    }

    /**
     * The headings of the text in order, each with its level, the id it has in the HTML and its cleaned words.
     *
     * @return list<array{level: int, id: string, words: string}>
     */
    public function headings(): array
    {
        return $this->headings;
    }

    /**
     * How many characters nobody sees were removed.
     */
    public function hiddenCount(): int
    {
        return $this->hidden;
    }

    /**
     * How many images were left out.
     */
    public function imageCount(): int
    {
        return $this->images;
    }

    /**
     * How many attached files were left out.
     */
    public function attachmentCount(): int
    {
        return $this->attachments;
    }

    /**
     * How many links into the journal were replaced, words and all.
     */
    public function journalLinkCount(): int
    {
        return $this->journalLinks;
    }

    /**
     * How many blocks of raw HTML were left out, words and all.
     */
    public function htmlBlockCount(): int
    {
        return $this->htmlBlocks;
    }

    /**
     * Takes away images, uploads, raw HTML and the address of every link, and writes task marks as text.
     */
    private function leaveOut(Document $document): void
    {
        foreach ($this->nodesOf($document) as $node) {
            match (true) {
                $node instanceof Image => $this->leaveOutImage($node),
                $node instanceof Link => $this->unwrapLink($node),
                $node instanceof HtmlBlock => $this->leaveOutBlock($node),
                $node instanceof HtmlInline => $node->detach(),
                $node instanceof TaskListItemMarker => $this->writeMark($node),
                default => null,
            };
        }
    }

    /**
     * Takes away a block of raw HTML and counts it.
     */
    private function leaveOutBlock(HtmlBlock $block): void
    {
        $this->htmlBlocks++;

        $block->detach();
    }

    /**
     * Writes the box of a task as a character.
     */
    private function writeMark(TaskListItemMarker $marker): void
    {
        $mark = $marker->isChecked() ? self::DONE : self::OPEN;

        $marker->replaceWith(new Text($mark));
    }

    /**
     * Takes away an image and counts it, as an attachment when the file was uploaded.
     */
    private function leaveOutImage(Image $image): void
    {
        if ($this->isUpload($image->getUrl())) {
            $this->attachments++;
        } else {
            $this->images++;
        }

        $image->detach();
    }

    /**
     * Puts the words of a link in its place. A link to an uploaded file goes with its words, and one into the journal
     * leaves a neutral word, as its words may be the title of a record.
     */
    private function unwrapLink(Link $link): void
    {
        if ($this->isUpload($link->getUrl())) {
            $this->attachments++;

            $link->detach();

            return;
        }

        if ($this->leadsIntoJournal($link->getUrl())) {
            $this->journalLinks++;

            $link->replaceWith(new Text(__('core.share.hidden.record')));

            return;
        }

        foreach (iterator_to_array($link->children()) as $child) {
            $link->insertBefore($child);
        }

        $link->detach();
    }

    /**
     * Whether the address is that of an uploaded file.
     */
    private function isUpload(string $url): bool
    {
        return preg_match(self::UPLOAD, $url) === 1;
    }

    /**
     * Whether the address names a record, a host of the journal, a local one or a place without a scheme. An anchor
     * within the page does not.
     */
    private function leadsIntoJournal(string $url): bool
    {
        if (str_starts_with($url, '#')) {
            return false;
        }

        if (preg_match(self::RECORD, $url) === 1) {
            return true;
        }

        $isRelative = parse_url($url, PHP_URL_SCHEME) === null && ! str_starts_with($url, '//');
        $host = (string) parse_url($url, PHP_URL_HOST);

        $isNumber = filter_var(trim($host, '[]'), FILTER_VALIDATE_IP) !== false;

        return $isRelative || $isNumber || $this->addresses->standIn($url);
    }

    /**
     * Makes one text of texts that follow each other, so nothing is read in halves.
     */
    private function mergeTexts(Document $document): void
    {
        foreach ($this->nodesOf($document) as $node) {
            $before = $node->previous();

            if ($node instanceof Text && $before instanceof Text) {
                $before->append($node->getLiteral());

                $node->detach();
            }
        }
    }

    /**
     * Writes a block as plain words when a name stands across its marks or lines, before any part of it is cleaned by
     * itself.
     */
    private function joinSplitNames(Document $document): void
    {
        foreach ($this->nodesOf($document) as $node) {
            if (! $node instanceof Paragraph && ! $node instanceof Heading && ! $node instanceof TableCell) {
                continue;
            }

            $pieces = array_map($this->withoutNames(...), $this->piecesOf($node));
            $whole = $this->withoutNames($this->wordsOf($node));

            if ($whole !== implode($pieces)) {
                $this->writeAsWords($node, $whole);
            }
        }
    }

    /**
     * Puts the words in place of everything in the block.
     */
    private function writeAsWords(Node $block, string $words): void
    {
        foreach (iterator_to_array($block->children()) as $child) {
            $child->detach();
        }

        $block->appendChild(new Text($words));
    }

    /**
     * Cleans the words and code of every node.
     */
    private function cleanTexts(Document $document): void
    {
        foreach ($this->nodesOf($document) as $node) {
            if ($node instanceof FencedCode) {
                $this->writeAsPlainCode($node);
            } elseif ($node instanceof Text) {
                $node->setLiteral($this->plain($node->getLiteral()));
            } elseif ($node instanceof Code || $node instanceof IndentedCode) {
                $node->setLiteral($this->code($node->getLiteral()));
            }
        }
    }

    /**
     * Puts a code block that names a language in a plain one, which names none.
     */
    private function writeAsPlainCode(FencedCode $fenced): void
    {
        $code = new IndentedCode();

        $code->setLiteral($this->code($fenced->getLiteral()));

        $fenced->replaceWith($code);
    }

    /**
     * Writes a block as plain words when a reference stands across its marks, so no part of it stays.
     */
    private function joinSplitReferences(Document $document): void
    {
        foreach ($this->nodesOf($document) as $node) {
            if (! $node instanceof Paragraph && ! $node instanceof Heading && ! $node instanceof TableCell) {
                continue;
            }

            $words = $this->wordsOf($node);
            $cleaned = $this->withoutReferences($words);

            if (! $this->holdsCodeWithAt($node)) {
                $cleaned = $this->withoutHandles($cleaned);
            }

            if ($cleaned === $words) {
                continue;
            }

            $this->writeAsWords($node, $cleaned);
        }
    }

    /**
     * Whether the block holds code with an at sign, which stays as it is.
     */
    private function holdsCodeWithAt(Node $block): bool
    {
        return array_any(
            $this->nodesOf($block),
            static fn (Node $node): bool => $node instanceof Code && str_contains($node->getLiteral(), '@'),
        );
    }

    /**
     * The words of a block as a reader sees them.
     */
    private function wordsOf(Node $block): string
    {
        return implode($this->piecesOf($block));
    }

    /**
     * The words of a block in the pieces its marks and lines cut them into.
     *
     * @param  Node  $block
     * @return list<string>
     */
    private function piecesOf(Node $block): array
    {
        $pieces = [];

        foreach ($this->nodesOf($block) as $node) {
            if ($node instanceof StringContainerInterface) {
                $pieces[] = $node->getLiteral();
            } elseif ($node instanceof Newline) {
                $pieces[] = ' ';
            }
        }

        return $pieces;
    }

    /**
     * Takes away a first heading that says what the title says.
     *
     * @param  Document  $document
     * @param  Option<string>  $title
     * @return void
     */
    private function leaveOutRepeatedTitle(Document $document, Option $title = new None()): void
    {
        $first = $document->firstChild();

        foreach ($title as $words) {
            if ($first instanceof Heading && $this->isSameWords($this->wordsOf($first), $words)) {
                $first->detach();
            }
        }
    }

    /**
     * Whether two texts say the same, apart from capitals and spacing.
     */
    private function isSameWords(string $one, string $other): bool
    {
        $plain = static fn (string $words): string => mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', $words)));

        return $plain($one) === $plain($other);
    }

    /**
     * Gives every heading an id for an outline that holds no word of it.
     */
    private function numberHeadings(Document $document): void
    {
        $number = 0;

        foreach ($this->nodesOf($document) as $node) {
            if ($node instanceof Heading) {
                $id = 'section-'.++$number;

                $node->data->set('attributes/id', $id);

                $this->headings[] = [
                    'level' => $node->getLevel(),
                    'id' => $id,
                    'words' => $this->wordsOf($node),
                ];
            }
        }
    }

    /**
     * The node and everything in it, read before any of it changes.
     *
     * @param  Node  $node
     * @return list<Node>
     */
    private function nodesOf(Node $node): array
    {
        return iterator_to_array($node->iterator(), preserve_keys: false);
    }

    /**
     * The text without characters nobody sees, which are counted.
     */
    private function withoutUnseen(string $text): string
    {
        $spaced = (string) preg_replace(UnseenCharacters::OTHER_SPACES, ' ', $text, count: $spaces);
        $parts = (array) preg_split(UnseenCharacters::IN_PROSE, $spaced);

        $this->hidden += $spaces + count($parts) - 1;

        return implode($parts);
    }

    /**
     * The text with a neutral word for every secret, address of the journal, record and named user or agent.
     */
    private function withoutReferences(string $text): string
    {
        $text = (string) preg_replace(self::SECRET, __('core.share.hidden.secret'), $text);

        $text = $this->addresses->replacedIn($text, __('core.share.hidden.link'));

        $text = (string) preg_replace(self::RECORD, __('core.share.hidden.record'), $text);

        return $this->withoutNames($text);
    }

    /**
     * The text with a neutral word for every user or agent mentioned by name.
     */
    private function withoutNames(string $text): string
    {
        foreach ($this->names as $name) {
            $parts = array_map(preg_quote(?, '/'), explode(' ', $name));
            $written = implode(self::BETWEEN_PARTS, $parts);
            $mention = '/'.self::BEFORE_AT.'@[*_~`]*'.$written.'(?![\p{L}\p{N}])/iu';

            $text = (string) preg_replace($mention, __('core.share.hidden.person'), $text);
        }

        return $text;
    }

    /**
     * The text with a neutral word for every other word after an at sign.
     */
    private function withoutHandles(string $text): string
    {
        return (string) preg_replace(self::PERSON, __('core.share.hidden.person'), $text);
    }
}
