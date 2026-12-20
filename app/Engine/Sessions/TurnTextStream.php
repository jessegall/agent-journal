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
use Illuminate\Support\Carbon;

/**
 * Passes the texts an agent writes during one turn to their receivers, several words at a time.
 */
final class TurnTextStream
{
    /**
     * How long words are gathered before they are passed on, in milliseconds.
     */
    private const int GATHERED_MILLISECONDS = 120;

    /**
     * The type of the text in hand; none before the first one.
     *
     * @var Option<DriverTextType>
     */
    private Option $type;

    /**
     * The words written since the last piece.
     *
     * @var list<string>
     */
    private array $words = [];

    /**
     * The pieces of each reply text of the turn, by the number of the text.
     *
     * @var array<int, list<string>>
     */
    private array $replyPieces = [];

    private int $number = 0;

    private int $position = 0;

    private Carbon $passedAt;

    /**
     * @param  RunOrigin  $origin
     * @param  list<TurnTextReceiver>  $receivers
     */
    public function __construct(private readonly RunOrigin $origin, private readonly array $receivers)
    {
        $this->type = None::create();
        $this->passedAt = Carbon::now();
    }

    /**
     * Starts a new text of the type, after passing on what is left of the one before it.
     */
    public function start(DriverTextType $type): void
    {
        $this->finish();

        $this->type = Some::create($type);
        $this->number++;
        $this->position = 0;
    }

    /**
     * Adds words to the text in hand, and passes on what was gathered once enough time went by.
     */
    public function add(string $words): void
    {
        $this->words[] = $words;

        if ($this->isReplying()) {
            $this->replyPieces[$this->number][] = $words;
        }

        if ($this->passedAt->diffInMilliseconds() >= self::GATHERED_MILLISECONDS) {
            $this->finish();
        }
    }

    /**
     * Every reply text of the turn as it was written, the one in hand last.
     *
     * @return list<string>
     */
    public function replies(): array
    {
        return array_map(implode(?), array_values($this->replyPieces));
    }

    /**
     * Passes on the words that were gathered, if any.
     */
    public function finish(): void
    {
        if ($this->words === []) {
            return;
        }

        foreach ($this->type as $type) {
            $this->position++;

            $piece = new TurnTextPiece($type, $this->number, $this->position, implode($this->words));

            foreach ($this->receivers as $receiver) {
                $receiver->receive($this->origin, $piece);
            }
        }

        $this->words = [];
        $this->passedAt = Carbon::now();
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
