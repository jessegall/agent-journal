<?php

declare(strict_types=1);

namespace Domain\Documents\Contracts\Reports;

use App\Records\Pages\Data\RecordCard;
use App\Support\Data\TextSelection;
use App\Support\Text\Exceptions\SectionMissing;
use Domain\Documents\Data\DocumentListSelection;
use Domain\Documents\Data\PublicationCard;
use Domain\Documents\Data\PublicationList;
use Domain\Documents\Data\RecordInspection;
use Domain\Documents\Data\RecordText;
use Domain\Documents\Data\ReportView;
use Domain\Documents\Exceptions\ReportMissing;

/**
 * Reads the filed reports: a page of them, or one by its number.
 *
 * @deprecated
 */
interface ReportSource
{
    /**
     * The reports that match the filters.
     */
    public function list(DocumentListSelection $filters): PublicationList;

    /**
     * The cards of these published reports by id, or with words given each as a search result that shows where they
     * matched.
     *
     * @param  string|list<string>  ...$ids
     * @return array<string, PublicationCard>
     */
    public function cardsOf(string $words, array|string ...$ids): array;

    /**
     * How many reports are still open.
     */
    public function openCount(): int;

    /**
     * @throws ReportMissing
     */
    public function show(int $number): ReportView;

    /**
     * A bounded read of the report's text.
     *
     * @throws ReportMissing|SectionMissing
     */
    public function read(int $number, TextSelection $selection): RecordText;

    /**
     * @throws ReportMissing
     */
    public function inspect(int $number): RecordInspection;

    /**
     * The records linked to this one that the actor may see.
     *
     * @return list<RecordCard>
     */
    public function links(int $number): array;
}
