<?php

namespace Tests\Fixtures\ReaderShapes;

use App\Engine\Utils\Contracts\Reader as AnswerReader;
use App\Http\Pages\Contracts\PageReader;
use Attribute;

interface PageAnswer extends PageReader {}

abstract class PageAnswerSource implements PageAnswer
{
    public function read(): string { return 'page'; }
    public function reloadSignals(): array { return [\stdClass::class, ['broadcastName' => 'changed']]; }
}

final class InheritedPageReader extends PageAnswerSource {}

final class ContextReader implements AnswerReader
{
    public function read(): string { return 'one'; }
    public static function make(): self { return new self(); }
}

final class SubjectReader
{
    public function read(string $id): string { return $id; }
    public function readMany(array $ids): array { return $ids; }
}

final class WireParser {}

#[Attribute]
final class ReaderAttribute {}

trait SharedReader {}
