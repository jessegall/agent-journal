<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Drivers\Enums\DriverTextType;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\TurnTextReceiver;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Dto\TurnTextPiece;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;

/**
 * Passes the texts an agent writes during one turn to their receivers, several words at a time. An unfinished word waits
 * for its end, so a key is recognized whole; the rest of a text that holds one is not passed on.
 */
final class TurnTextStream
{
    /**
     * How long words are gathered before they are passed on, in milliseconds.
     */
    private const int GATHERED_MILLISECONDS = 120;

    /**
     * The characters a word is made of; a key has no others.
     */
    private const string WORD_CHARACTERS = 'A..Za..z0..9_-';

    /**
     * The most bytes of an unfinished word that are held.
     */
    private const int HELD_BYTE_LIMIT = 4_096;

    /**
     * The type of the text in hand; none before the first one.
     *
     * @var Option<DriverTextType>
     */
    private Option $type;

    /**
     * The words that were not passed on yet.
     *
     * @var list<string>
     */
    private array $words = [];

    /**
     * The pieces of each reply text of the turn, by the id of the text.
     *
     * @var array<string, list<string>>
     */
    private array $replyPieces = [];

    private int $number = 0;

    private int $position = 0;

    /**
     * Whether the rest of the text in hand is kept from the receivers.
     */
    private bool $isHidden = false;

    /**
     * When the text in hand began.
     */
    private CarbonImmutable $startedAt;

    private Carbon $passedAt;

    /**
     * @param  RunOrigin  $origin
     * @param  list<TurnTextReceiver>  $receivers
     */
    public function __construct(private readonly RunOrigin $origin, private readonly array $receivers)
    {
        $this->type = None::create();
        $this->startedAt = CarbonImmutable::now();
        $this->passedAt = Carbon::now();
    }

    /**
     * Starts a new text of the type, after passing on the whole words of one that did not end.
     */
    public function start(DriverTextType $type): void
    {
        $this->passOn($this->wholeWords());

        $this->type = Some::create($type);
        $this->startedAt = CarbonImmutable::now();
        $this->number++;
        $this->position = 0;
        $this->words = [];
        $this->isHidden = false;
    }

    /**
     * Adds words to the text in hand, and passes on what was gathered once enough time went by.
     */
    public function add(string $words): void
    {
        $this->words[] = $words;

        if ($this->isReplying()) {
            $this->replyPieces[TurnTextPiece::idOfText($this->number)][] = $words;
        }

        if ($this->passedAt->diffInMilliseconds() >= self::GATHERED_MILLISECONDS) {
            $this->passOn($this->wholeWords());
        }
    }

    /**
     * Every reply text of the turn as it was written, by its id, the one in hand last.
     *
     * @return array<string, string>
     */
    public function replies(): array
    {
        return array_map(implode(?), $this->replyPieces);
    }

    /**
     * Passes on everything that was held, as the text in hand ended.
     */
    public function finish(): void
    {
        $this->passOn(implode($this->words));
    }

    /**
     * What was written since the last piece, without the word that may not have ended.
     */
    private function wholeWords(): string
    {
        return rtrim(implode($this->words), self::WORD_CHARACTERS);
    }

    /**
     * Passes on the text and holds what was written after it. From a key or an endless word on, the text in hand is
     * hidden.
     */
    private function passOn(string $text): void
    {
        $held = substr(implode($this->words), strlen($text));

        $this->words = [$held];
        $this->passedAt = Carbon::now();

        if (strlen($held) > self::HELD_BYTE_LIMIT || ! MessageKeyFilter::allows($text)) {
            $this->isHidden = true;
        }

        if ($this->isHidden) {
            return;
        }

        foreach (Option::fromValue($text) as $words) {
            $this->type->forAll($this->send($words, ?));
        }
    }

    /**
     * Gives the words to every receiver, as the next piece of the text in hand.
     */
    private function send(string $words, DriverTextType $type): void
    {
        $this->position++;

        $piece = new TurnTextPiece($type, $this->number, $this->position, $words, $this->startedAt);

        foreach ($this->receivers as $receiver) {
            $receiver->receive($this->origin, $piece);
        }
    }

    /**
     * Whether the text in hand is part of the reply, not a thought.
     */
    private function isReplying(): bool
    {
        return $this->type
            ->filter(static fn (DriverTextType $type): bool => $type->is(DriverTextType::Reply))
            ->isDefined();
    }
}
