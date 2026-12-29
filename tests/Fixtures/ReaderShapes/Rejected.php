<?php

namespace Tests\Fixtures\ReaderShapes;

interface Reader {}

// An unrelated interface with the same short name cannot establish the shape.
final class MissingContractReader implements Reader
{
    public function read(): string { return 'one'; }
}

final class OptionalSubjectReader
{
    public function read(string $id = 'one'): string { return $id; }
}

final class ExtraAnswerReader
{
    public function read(string $id): string { return $id; }
    public function clear(): void {}
}

final class SignalsOnlyReader
{
    public function reloadSignals(): array { return []; }
}

final class UntypedReader
{
    public function read(string $id) { return $id; }
}

final class ScalarBatchReader
{
    public function read(string $id): string { return $id; }
    public function readMany(string $id): string { return $id; }
}

final class ContractArgumentReader implements \App\Engine\Utils\Contracts\Reader
{
    public function read(string $id = 'one'): string { return $id; }
}
