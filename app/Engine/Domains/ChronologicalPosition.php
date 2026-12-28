<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * The place of a record in time: when it was created, then its id, so two records of one moment keep one order. Its text
 * sorts as the records do.
 */
final readonly class ChronologicalPosition
{
    /**
     * What the text of a position looks like.
     */
    public const string PATTERN = '[0-9]{4}-[0-9]{2}-[0-9]{2}T[0-9]{2}:[0-9]{2}:[0-9]{2}\.[0-9]{6}Z,[0-9A-Za-z]{26}';

    private const string SEPARATOR = ',';

    private const string FORMAT = 'Y-m-d\TH:i:s.u\Z';

    private function __construct(
        public string $at,
        public string $id,
    ) {}

    /**
     * The position of a record.
     */
    public static function of(Model $record): self
    {
        $createdAt = Carbon::parse($record->getAttribute('created_at'));

        return self::at($createdAt, (string) $record->getKey());
    }

    /**
     * The position of the record of the id created at the time, such as a resource's createdAt and id.
     */
    public static function at(CarbonInterface $createdAt, string $id): self
    {
        return new self(self::textOfMoment($createdAt), $id);
    }

    /**
     * The moment as the text of a position opens with it, which sorts before every record of that moment.
     */
    public static function textOfMoment(CarbonInterface $moment): string
    {
        return $moment->copy()->utc()->format(self::FORMAT);
    }

    /**
     * The position its text says.
     */
    public static function fromText(string $text): self
    {
        [$at, $id] = explode(self::SEPARATOR, $text, 2);

        return new self($at, $id);
    }

    /**
     * The position as one text.
     */
    public function toText(): string
    {
        return $this->at.self::SEPARATOR.$this->id;
    }
}
