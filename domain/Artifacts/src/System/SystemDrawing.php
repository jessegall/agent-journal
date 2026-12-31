<?php

declare(strict_types=1);

namespace Domain\Artifacts\System;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Dom\Element;
use Dom\HTMLDocument;
use Dom\Node;
use Domain\Artifacts\Enums\DrawingPart;

/**
 * Cuts the drawing of a component out of its finished still screen, leaving out the documentation around it. Only
 * removes and adds fixed lines, so what is shown stays as safe as the screen it comes from.
 */
final readonly class SystemDrawing
{
    private const string DOCUMENTATION = '.ds-top, .ds-refs, .ds-pane-label, .ds-names, .ds-pins';

    private const string CAPTIONS = '.ds-sec-title, .ds-cap';

    private const string DRAWING_STYLE = 'html,body{margin:0}body{display:flex;height:100vh;overflow:hidden;'
        .'box-sizing:border-box;align-items:safe center;justify-content:safe center}'
        .'body>*{flex:none;max-width:100%;box-sizing:border-box}'
        .'body>[data-theme]{display:flex;flex-direction:column;align-items:safe center;justify-content:safe center;'
        .'width:100%;height:100%;padding:12px;margin:0;border:0;border-radius:0}';

    private const string PANE_STYLE = 'html,body{margin:0}body{padding:0}body>[data-theme]{min-height:100vh;'
        .'box-sizing:border-box;margin:0;border:0;border-radius:0;padding:16px}';

    /**
     * The file with only the asked part of the preview, drawn in the theme.
     *
     * @param  string  $html  a finished still screen
     * @param  DrawingPart  $part
     * @param  Option<string>  $theme  the name of a theme, as the design system's values name it
     * @return string
     */
    public function cut(string $html, DrawingPart $part, Option $theme = new None()): string
    {
        $document = HTMLDocument::createFromString($html, LIBXML_NOERROR);
        $body = $document->body;

        if ($body === null) {
            return $html;
        }

        $pane = $this->paneOf($body, $theme);
        $scope = $pane->getOrElse($body);
        $subject = $this->subjectOf($part, $scope);

        $this->removeFrom($subject, $part);

        $kept = $this->wrapped($document, $subject, $pane);

        $body->replaceChildren(...$kept);

        foreach ($theme as $name) {
            $document->documentElement?->setAttribute('data-theme', $name);
        }

        $style = $document->createElement('style');

        $style->textContent = $part === DrawingPart::Drawing ? self::DRAWING_STYLE : self::PANE_STYLE;

        $document->head?->appendChild($style);

        return $document->saveHtml();
    }

    /**
     * The pane of the theme, or else the first pane; none when the preview has no panes.
     *
     * @param  Element  $body
     * @param  Option<string>  $theme
     * @return Option<Element>
     */
    private function paneOf(Element $body, Option $theme = new None()): Option
    {
        foreach ($theme as $name) {
            $asked = Option::fromValue($body->querySelector("[data-theme=\"{$name}\"]"));

            if ($asked->isDefined()) {
                return $asked;
            }
        }

        return Option::fromValue($body->querySelector('[data-theme]'));
    }

    /**
     * The first element of the first selector that finds one, or else the scope itself.
     */
    private function firstOf(Element $scope, string ...$selectors): Element
    {
        foreach ($selectors as $selector) {
            $found = $scope->querySelector($selector);

            if ($found !== null) {
                return $found;
            }
        }

        return $scope;
    }

    /**
     * Takes the documentation out, and for a drawing the captions too.
     */
    private function removeFrom(Element $subject, DrawingPart $part): void
    {
        $selector = $part === DrawingPart::Drawing ? self::DOCUMENTATION.', '.self::CAPTIONS : self::DOCUMENTATION;

        foreach (iterator_to_array($subject->querySelectorAll($selector)) as $found) {
            $found->remove();
        }
    }

    /**
     * What the body holds: the subject, inside a copy of its pane when there is one.
     *
     * @param  HTMLDocument  $document
     * @param  Element  $subject
     * @param  Option<Element>  $pane
     * @return list<Node>
     */
    private function wrapped(HTMLDocument $document, Element $subject, Option $pane = new None()): array
    {
        $isWholeBody = $subject === $document->body;
        $isWholePane = $pane->filter(static fn (Element $found): bool => $subject === $found)->isDefined();
        $content = $this->contentOf($isWholeBody, $isWholePane, $subject);

        foreach ($pane as $found) {
            /**
             * @var Element $wrapper
             */
            $wrapper = $found->cloneNode(false);

            $wrapper->append(...$content);

            return [$wrapper];
        }

        return array_values($content);
    }

    /**
     * The part of the drawing that is shown.
     */
    private function subjectOf(DrawingPart $part, Element $scope): Element
    {
        if ($part !== DrawingPart::Drawing) {
            return $scope;
        }

        return $this->firstOf($scope, '.ds-drawing', '.ds-sec');
    }

    /**
     * The elements that are drawn.
     *
     * @param  bool  $isWholeBody
     * @param  bool  $isWholePane
     * @param  Element  $subject
     * @return array<int, Node>
     */
    private function contentOf(bool $isWholeBody, bool $isWholePane, Element $subject): array
    {
        if (! $isWholeBody && ! $isWholePane) {
            return [$subject];
        }

        return iterator_to_array($subject->childNodes);
    }
}
