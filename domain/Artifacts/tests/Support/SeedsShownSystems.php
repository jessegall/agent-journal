<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Support;

/**
 * The files of made-up design systems with components in groups, or with colours and rules only.
 */
trait SeedsShownSystems
{
    use SeedsDesignSystems;

    /**
     * Components in two groups, a cover and an overview that are no components, and one without a preview.
     *
     * @return array<string, string>
     */
    private function groupedFiles(): array
    {
        $preview = static fn (string $group, int $height): string => "<!-- @dsCard group=\"Parts: {$group}\""
            ." height={$height} -->\n<header class=\"ds-top\"><h1>Words about it</h1></header>"
            .'<div class="ds-pane" data-theme="light"><div class="ds-pane-label">Light</div>'
            .'<div class="ds-drawing"><button class="spoke-button">Book it</button></div></div>'
            .'<div class="ds-pane" data-theme="dark"><div class="ds-drawing"><button class="spoke-button">Dark</button></div></div>';

        return [
            'components/Button/preview.html' => $preview('Buttons', 240),
            'components/Button/README.md' => "Button books a repair.\n\n## When to use it\n\n- For the one next step.\n- See [Switch](../Switch/README.md).\n",
            'components/LinkButton/preview.html' => $preview('Buttons', 300),
            'components/LinkButton/README.md' => 'Leads to another page.',
            'components/WideButton/preview.html' => $preview('Buttons', 500),
            'components/IconButton/preview.html' => $preview('Buttons', 100),
            'components/Switch/preview.html' => $preview('Fields', 300),
            'components/Switch/README.md' => 'Turns a setting on or off.',
            'components/Notice/README.md' => 'Says that something happened.',
            'components/Cover/preview.html' => '<!-- @dsCard height=288 --><div>Cover</div>',
            'components/Components/preview.html' => '<!-- @dsCard height=900 --><div>All of them</div>',
        ];
    }

    /**
     * Colours and rules and nothing else.
     *
     * @return array<string, string>
     */
    private function plainFiles(): array
    {
        return [
            'tokens.json' => json_encode([
                'name' => 'Harbour',
                'color' => [
                    'tokens' => [
                        [
                            'name' => 'foam',
                            'value' => '#ffffff',
                        ],
                        [
                            'name' => 'night',
                            'value' => '#0d1b29',
                        ],
                        [
                            'name' => 'signal',
                            'value' => '#e2542b',
                        ],
                    ],
                ],
            ], JSON_THROW_ON_ERROR),
            'README.md' => "# Harbour\n\nPlain and read from a distance.\n\n- One colour asks for you.\n",
            'components/bundle.css' => '.harbour{color:var(--night)}',
        ];
    }

    /**
     * The made-up system without its components and its page.
     *
     * @return array<string, string>
     */
    private function onlyFiles(): array
    {
        return [
            ...$this->plainFiles(),
            'components/Button/README.md' => '',
            'components/Button/preview.html' => '',
            'components/bundle.js' => '',
            'basics.html' => '',
        ];
    }
}
