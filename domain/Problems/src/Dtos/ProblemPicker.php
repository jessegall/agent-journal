<?php

declare(strict_types=1);

namespace Domain\Problems\Dtos;

use App\Actors\ActorReference;
use Illuminate\Http\Request;
use Spatie\LaravelData\Dto;

/**
 * What the Ask for help picker asks: a search over the agents, the page, whether the new agent's start choices are
 * wanted, and the read key; every value is bounded before any read.
 */
final class ProblemPicker extends Dto
{
    /**
     * The longest search a request may carry.
     */
    public const int QUERY_MAXIMUM = 100;

    private const int READ_KEY_MAXIMUM = 64;

    public function __construct(
        public readonly string $query,
        public readonly ProblemPage $page,
        public readonly string $readKey,
    ) {}

    public static function fromRequest(Request $request, ActorReference $viewer): self
    {
        $query = trim($request->string('helpQuery')->limit(self::QUERY_MAXIMUM, '')->toString());

        $page = ProblemPage::fromCursor('help:'.$query, $request->string('helpCursor')->toString(), $viewer);
        $readKey = $request->string('helpReadKey')->limit(self::READ_KEY_MAXIMUM, '')->toString();

        return new self(
            $query,
            $page,
            $readKey,
        );
    }
}
