<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Data\DialogReferenceData;
use Domain\Chat\Enums\SearchScope;
use Domain\Chat\Http\Dialogs\SearchFileDialog;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The words of a search, where it looked, and the total and first hits returned by the tool.
 */
#[TypeScript]
final class ChatSearchData extends JournalData
{
    /**
     * The most hits a search mark shows inline.
     */
    public const int HIT_LIMIT = 5;

    /**
     * @param  SearchScope  $scope
     * @param  string  $words
     * @param  int  $count
     * @param  list<ChatSearchHitData>  $hits
     * @param  Option<DialogReferenceData>  $fileDialog
     */
    public function __construct(
        public readonly SearchScope $scope,
        public readonly string $words,
        public readonly int $count,
        #[DataCollectionOf(ChatSearchHitData::class)]
        public readonly array $hits,
        public readonly Option $fileDialog = new None(),
    ) {}

    /**
     * A search limited to the results that fit under a mark.
     *
     * @param  SearchScope  $scope
     * @param  string  $words
     * @param  list<ChatSearchHitData>  $hits
     * @return self
     */
    public static function of(SearchScope $scope, string $words, array $hits): self
    {
        $count = count($hits);
        $shown = array_slice($hits, 0, self::HIT_LIMIT);

        return new self($scope, $words, $count, $shown);
    }

    /**
     * The search with its hits able to open a file from the mark they belong to.
     */
    public function inMark(string $markId): self
    {
        if (! in_array($this->scope, [SearchScope::Files, SearchScope::Code], true)) {
            return $this;
        }

        $reference = DialogReferenceData::forRecord(SearchFileDialog::class, $markId);

        return clone ($this, ['fileDialog' => new Some($reference)]);
    }
}
