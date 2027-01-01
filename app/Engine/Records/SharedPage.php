<?php

declare(strict_types=1);

namespace App\Engine\Records;

use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * The texts of a shared record, which are all of it that can leave the journal.
 */
final readonly class SharedPage
{
    /**
     * @param  string  $title
     * @param  Option<string>  $summary
     * @param  Option<string>  $body  in Markdown
     */
    private function __construct(
        public string $title,
        public Option $summary = new None(),
        public Option $body = new None(),
    ) {}

    /**
     * What changes when a text of the page does.
     */
    public function fingerprint(): string
    {
        $texts = [$this->title, $this->summary->getOrElse(null), $this->body->getOrElse(null)];

        return hash('sha256', json_encode($texts, JSON_THROW_ON_ERROR));
    }

    /**
     * A page to read: a title, with a summary and a text in Markdown when the record has them.
     *
     * @param  string  $title
     * @param  Option<string>  $summary
     * @param  Option<string>  $body
     * @return self
     */
    public static function reader(string $title, Option $summary = new None(), Option $body = new None()): self
    {
        return new self($title, $summary, $body);
    }
}
