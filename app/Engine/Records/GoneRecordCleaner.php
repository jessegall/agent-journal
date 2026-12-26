<?php

declare(strict_types=1);

namespace App\Engine\Records;

use App\Engine\Options\Option;
use App\Engine\Records\Models\Link;
use App\Engine\Records\Models\RecordShare;
use App\Engine\Records\Models\RecordTransfer;
use Illuminate\Database\Eloquent\Relations\Relation;

/**
 * Deletes the links, shares and transfers of records that are gone: they name a record by its type and id, so nothing
 * deletes them with it.
 */
final readonly class GoneRecordCleaner
{
    /**
     * The models whose rows name records.
     */
    private const array MODELS = [Link::class, RecordShare::class, RecordTransfer::class];

    /**
     * The most rows one round deletes for one type of records; the next round deletes the rest.
     */
    private const int ROUND_LIMIT = 5_000;

    /**
     * Deletes them for each type a domain offers; records of a domain that is switched off are not gone.
     */
    public function __invoke(): void
    {
        foreach (self::MODELS as $model) {
            foreach ($model::recordEnds() as $end) {
                $this->clear($model, $end);
            }
        }
    }

    /**
     * Deletes the rows of the model that name a gone record at the end.
     *
     * @param  class-string<Link|RecordShare|RecordTransfer>  $model
     * @param  string  $end
     */
    private function clear(string $model, string $end): void
    {
        foreach ($model::typesNamedAt($end) as $type) {
            // A record that is part of another one, such as a message, is named as well.
            foreach (Option::fromValue(Relation::getMorphedModel($type)) as $class) {
                $model::query()->namingGone($end, $type, new $class())->limit(self::ROUND_LIMIT)->delete();
            }
        }
    }
}
