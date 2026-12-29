<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Casts\OptionCast;
use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Whom or what a record can go to, in a dialog that finds one by its name. Of several each choice is saved at once; of
 * one the button at the end sends it.
 */
#[TypeScript]
final class RecordReceiversData extends JournalData
{
    /**
     * @param  string  $title
     * @param  Option<string>  $line  which record it is about
     * @param  string  $searchLabel
     * @param  list<ReceiverGroupData>  $groups
     * @param  string  $emptyLabel  what stands there when the words find nobody
     * @param  string  $action  the address that takes the choice
     * @param  bool  $takesSeveral
     * @param  Option<string>  $submitLabel  the button that sends the one that is chosen
     * @param  Option<string>  $clearLabel  the button that takes every choice away
     * @param  Option<string>  $keepLabel  the box that has the one who had it still find it
     * @param  string  $field  the name under which the one choice is sent
     * @param  bool  $searchesServer  whether the server searches, and gives only some of the choices
     * @param  Option<string>  $note  what to know before choosing
     * @param  Option<ShareSectionData>  $section  a part a domain puts above the choices
     */
    public function __construct(
        public readonly string $title,
        public readonly Option $line,
        public readonly string $searchLabel,
        #[DataCollectionOf(ReceiverGroupData::class)]
        public readonly array $groups,
        public readonly string $emptyLabel,
        public readonly string $action,
        public readonly bool $takesSeveral,
        public readonly Option $submitLabel,
        public readonly Option $clearLabel,
        public readonly Option $keepLabel,
        public readonly string $field = 'receiver',
        public readonly bool $searchesServer = false,
        public readonly Option $note = new None(),
        #[WithCastAndTransformer(OptionCast::class, ShareSectionData::class)]
        public readonly Option $section = new None(),
    ) {}
}
