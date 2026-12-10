<?php

declare(strict_types=1);

namespace Domain\Memory\Http\Pages;

use App\Http\Data\ReaderFieldData;
use App\Http\Data\RecordReaderData;
use Domain\Memory\Http\Layouts\MemoryPageLayout;
use Domain\Memory\Models\Memory;
use Illuminate\Http\Request;
use PhpOption\Option;
use PhpOption\Some;
use Spatie\LaravelData\Optional;

/**
 * One memory beside the list. Opening it changes nothing.
 */
final class MemoryShowPage extends MemoryPageLayout
{
    private const string STATUS = 'Status';

    private const string WEIGHT = 'Weight';

    protected function selectedKey(Request $request): string|null
    {
        return $this->memoryId($request);
    }

    protected function reader(Request $request): Option
    {
        $memory = $this->memories->findOrFail($this->memoryId($request));
        $reader = RecordReaderData::from([
            'title' => "Memory {$memory->number}",
            'subtitle' => Optional::create(),
            'fields' => $this->fieldsOf($memory),
            'body' => $memory->text,
        ]);

        return Some::create($reader);
    }

    /**
     * The memory's short values.
     *
     * @return list<ReaderFieldData>
     */
    private function fieldsOf(Memory $memory): array
    {
        return [
            ReaderFieldData::from(['label' => self::STATUS, 'value' => $memory->status->value]),
            ReaderFieldData::from(['label' => self::WEIGHT, 'value' => (string) $memory->weight]),
        ];
    }

    /**
     * The id of the memory in the address.
     */
    private function memoryId(Request $request): string
    {
        return (string) $request->route('memory');
    }
}
