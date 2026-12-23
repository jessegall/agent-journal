<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Mentions;

/**
 * A message as it is searched for the records it names: its sentences in plain words, without its blocks of code.
 */
final readonly class MentionText
{
    /**
     * The code block.
     */
    private const string CODE_BLOCK = '~^[ \t]*(```|\~\~\~).*?(?:^[ \t]*\1|\z)~ms';

    /**
     * The end of a sentence, or of a line.
     */
    private const string SENTENCE_END = '~(?<=[.!?;])\s+|\R+~u';

    /**
     * @param  list<Sentence>  $sentences
     */
    private function __construct(private array $sentences) {}

    /**
     * The text of a message.
     */
    public static function fromMarkdown(string $markdown): self
    {
        $prose = (string) preg_replace(self::CODE_BLOCK, "\n", $markdown);
        $sentences = preg_split(self::SENTENCE_END, $prose) ?: [$prose];

        return new self(array_map(Sentence::fromWritten(...), $sentences));
    }

    /**
     * Every group of this many words side by side in one sentence.
     *
     * @param  int  $length
     * @return list<WordGroup>
     */
    public function groupsOf(int $length): array
    {
        $groups = array_map(static fn (Sentence $sentence): array => $sentence->groupsOf($length), $this->sentences);

        return array_merge(...$groups);
    }

    /**
     * Whether a name can stand in one of its sentences.
     *
     * @param  list<string>  $words  what users call such a record, such as document and doc
     * @return bool
     */
    public function canHoldName(array $words): bool
    {
        return array_any($this->sentences, static fn (Sentence $sentence): bool => $sentence->canHoldName($words));
    }

    /**
     * The whole text in plain words.
     */
    public function plain(): string
    {
        $sentences = array_map(
            static fn (Sentence $sentence): string => implode(' ', $sentence->words),
            $this->sentences,
        );

        return implode(' ', $sentences);
    }
}
