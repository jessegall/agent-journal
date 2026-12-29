<?php

declare(strict_types=1);

namespace Domain\Artifacts\Still;

/**
 * The one still file of a screen, with what was left out of it.
 */
final readonly class FinishedScreen
{
    /**
     * @param  string  $html
     * @param  list<LeftOutNote>  $leftOut
     * @param  int  $more  how many more things were left out than the notes name
     */
    public function __construct(public string $html, public array $leftOut, public int $more) {}
}
