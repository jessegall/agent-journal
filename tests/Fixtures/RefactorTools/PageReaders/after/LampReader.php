<?php

namespace Tests\Fixtures\RefactorTools\PageReaders;

use App\Engine\Records\Contracts\ReloadSignalReader;
use App\Http\Support\ReaderDecorator;
use App\Http\Support\RecordPageReader;

final readonly class LampReader extends RecordPageReader
{
    public function __construct(LampRequest $request, ReloadSignalReader $signals, ReaderDecorator $decorator)
    {
        parent::__construct($request, $signals, $decorator);
    }
}
