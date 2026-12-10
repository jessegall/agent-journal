<?php

declare(strict_types=1);

namespace App\Processes\Grammar\Pipelines;

use App\Bus\Contracts\CommandReader;
use App\Bus\Contracts\PipelineDefinition;
use App\Processes\Grammar\NodeRead;
use App\Processes\Grammar\Pipes\ParseFunctionBody;
use App\Processes\Grammar\Pipes\SkipKeywordFunctionHeader;
use App\Processes\Grammar\Unparsed\UnparsedCommand;
use App\Shell\Enums\TokenType;
use App\Support\Syntax\TokenCursor;

/**
 * function name [()] body: a function definition, not supported.
 *
 * @implements PipelineDefinition<UnparsedCommand, NodeRead>
 *
 * @deprecated
 */
final readonly class ReadKeywordFunctionPipeline implements CommandReader, PipelineDefinition
{
    public string $input = UnparsedCommand::class;

    public string $output = NodeRead::class;

    public static function reads(TokenCursor $cursor): bool
    {
        return $cursor->currentLiteral() === 'function' && $cursor->isNext(1, TokenType::Word);
    }

    public function pipes(): array
    {
        return [
            SkipKeywordFunctionHeader::class,
            ParseFunctionBody::class,
        ];
    }
}
