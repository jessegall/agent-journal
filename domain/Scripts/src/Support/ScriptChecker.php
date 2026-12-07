<?php

declare(strict_types=1);

namespace Domain\Scripts\Support;

use Domain\Scripts\Enums\DiagnosticCode;
use Domain\Scripts\Contracts\ScriptChecker as ScriptCheckerContract;
use Domain\Scripts\Data\ScriptRange;
use Domain\Scripts\Data\ScriptSource;
use Domain\Scripts\Dtos\ObjectDefinition;
use Domain\Scripts\Dtos\RegisteredKeyword;
use Domain\Scripts\Dtos\ScriptCheck;
use Domain\Scripts\Dtos\ScriptLine;
use Domain\Scripts\Exceptions\ScriptSyntaxError;
use App\Domains\ScriptCatalogue;

final readonly class ScriptChecker implements ScriptCheckerContract
{
    public function __construct(
        private ScriptParser $parser,
        private ScriptCompiler $compiler,
        private ScriptKeywordRegistry $keywords,
        private ScriptObjectRegistry $objects,
        private ScriptCatalogue $catalogue,
    ) {}

    public function check(ScriptSource $source): ScriptCheck
    {
        $catalogue = $this->catalogueDigest();
        $tokens = [];

        try {
            $lines = self::lines($source->text);
            $tokens = array_map(fn (ScriptLine $line) => $line->source, $lines);
            $compiled = $this->compiler->compile($source, $this->parser->parse($lines));
        } catch (ScriptSyntaxError $failure) {
            return new ScriptCheck([$failure->diagnostic], $tokens, null, $source->digest(), $catalogue);
        }

        return new ScriptCheck([], $tokens, $compiled, $source->digest(), $catalogue);
    }

    /**
     * @return list<ScriptLine>
     */
    private static function lines(string $text): array
    {
        $source = preg_split('/\R/u', $text);

        if ($source === false) {
            throw ScriptSyntaxError::at(DiagnosticCode::InvalidForm, new ScriptRange(1, 1, 1), 'Expected UTF-8.');
        }

        $indexes = array_keys($source);

        $lines = array_map(
            fn (string $line, int $number) => ScriptLine::read($line, $number + 1),
            $source,
            $indexes,
        );

        return array_values(collect($lines)->reject(fn (ScriptLine $line) => $line->isBlank())->all());
    }

    /**
     * The digest of every registered keyword and object with its availability, which a check is made against.
     */
    public function catalogueDigest(): string
    {
        $keywords = array_map(
            fn (RegisteredKeyword $keyword) => [
                $keyword,
                $this->keywords->isAvailable($keyword),
            ],
            $this->keywords->all(),
        );

        $objects = array_map(
            fn (ObjectDefinition $object) => [
                $object,
                $this->objects->isAvailable($object),
            ],
            $this->objects->all(),
        );

        $catalogue = json_encode([
            $keywords,
            $objects,
            $this->catalogue->eventTriggers(),
            $this->catalogue->hooks(),
            $this->catalogue->commands(),
        ], JSON_THROW_ON_ERROR);

        return hash('sha256', $catalogue);
    }
}
