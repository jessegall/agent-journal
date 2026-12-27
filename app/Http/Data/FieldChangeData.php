<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Bus\Command;
use App\Engine\Data\JournalData;
use App\Http\Actions\ReaderActionAddress;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Where a value that is changed on the page itself is saved, and under which name.
 */
#[TypeScript]
final class FieldChangeData extends JournalData
{
    public function __construct(
        public readonly string $name,
        public readonly string $href,
    ) {}

    /**
     * The change of one value of the record by the command.
     *
     * @param  class-string<Command>  $command
     * @param  string  $recordId
     * @param  string  $name
     * @return self
     */
    public static function ofCommand(string $command, string $recordId, string $name): self
    {
        return new self($name, ReaderActionAddress::of($command, $recordId, ReaderActionAddress::QUIET));
    }
}
