<?php

declare(strict_types=1);

namespace Domain\Memory\Http\Resolvers;

use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Memory\Http\Requests\MemoryRequest;

/**
 * The memory the address names, as the reader beside the list shows it.
 *
 * @implements PageResolver<RecordReaderData>
 */
final readonly class MemoryReaderResolver implements PageResolver
{
    private const string STATUS = 'Status';

    private const string WEIGHT = 'Weight';

    public function __construct(private MemoryRequest $request) {}

    /**
     * The memory's reader.
     */
    public function resolve(): RecordReaderData
    {
        $memory = $this->request->memory();

        return RecordReaderData::titled("Memory {$memory->number}")
            ->withField(self::STATUS, $memory->status->value)
            ->withField(self::WEIGHT, (string) $memory->weight)
            ->withBody($memory->text);
    }
}
