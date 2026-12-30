<?php

declare(strict_types=1);

namespace Tests\Support\ExtensionGuide;

/**
 * One Markdown file of the guide, as its text and its code blocks.
 */
final readonly class GuidePage
{
    /**
     * @param  string  $path  from the root of the journal
     * @param  string  $text
     * @param  list<GuideBlock>  $blocks
     * @param  list<array{int, string}>  $prose  each line outside a block, with its number
     */
    private function __construct(public string $path, public string $text, public array $blocks, public array $prose) {}

    /**
     * The page read from its text.
     */
    public static function of(string $path, string $text): self
    {
        $blocks = [];
        $prose = [];
        $openedAt = 0;
        $language = '';
        $lines = [];

        foreach (explode("\n", $text) as $index => $line) {
            $number = $index + 1;

            if (preg_match('/^\s*```(\w*)/', $line, $fence) === 1) {
                if ($openedAt === 0) {
                    [$openedAt, $language, $lines] = [$number, $fence[1], []];
                } else {
                    $blocks[] = new GuideBlock($openedAt, $language, implode("\n", $lines));

                    $openedAt = 0;
                }

                continue;
            }

            if ($openedAt === 0) {
                $prose[] = [$number, $line];
            } else {
                $lines[] = $line;
            }
        }

        return new self($path, $text, $blocks, $prose);
    }

    /**
     * The anchors of the headings, as a link names them.
     *
     * @return list<string>
     */
    public function anchors(): array
    {
        $anchors = [];

        foreach ($this->prose as [, $line]) {
            if (preg_match('/^#+\s+(.+)$/', $line, $heading) === 1) {
                $words = preg_replace('/[^\p{L}\p{N}\s_-]/u', '', mb_strtolower($heading[1]));

                $anchors[] = str_replace(' ', '-', trim((string) $words));
            }
        }

        return $anchors;
    }
}
