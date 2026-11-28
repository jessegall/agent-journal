<?php

declare(strict_types=1);

namespace App\Problems\Values;

use App\Support\ActorReference;
use Illuminate\Http\Request;

/**
 * What the Ask for help picker asks: a search over the agents, the page, whether the new agent's start choices are
 * wanted, and the read key; every value is bounded before any read.
 */
final readonly class ProblemPicker
{
    /**
     * The longest search a request may carry.
     */
    public const int QUERY_MAXIMUM = 100;

    private const int READ_KEY_MAXIMUM = 64;

    public function __construct(
        public string $query,
        public ProblemPage $page,
        public bool $isChoosingStart,
        public string $readKey,
    ) {}

    public static function fromRequest(Request $request, ActorReference $viewer): self
    {
        $query = trim($request->string('helpQuery')->limit(self::QUERY_MAXIMUM, '')->toString());

        return new self(
            $query,
            ProblemPage::fromCursor('help:'.$query, $request->string('helpCursor')->toString(), $viewer),
            $request->boolean('helpChooseStart'),
            $request->string('helpReadKey')->limit(self::READ_KEY_MAXIMUM, '')->toString(),
        );
    }
}
