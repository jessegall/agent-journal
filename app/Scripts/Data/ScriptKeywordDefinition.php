<?php

declare(strict_types=1);

namespace App\Scripts\Data;

use App\CommandRules\Enums\SyntaxForm;
use App\Profiles\Enums\KeywordCategory;
use App\Profiles\Enums\ScriptEffect;
use App\Scripts\Contracts\ScriptKeywordDefinition as ScriptKeywordDefinitionContract;
use App\Scripts\Contracts\ScriptStatement;
use App\Scripts\Contracts\ScriptTrigger;
use Spatie\LaravelData\Dto;

final class ScriptKeywordDefinition extends Dto implements ScriptKeywordDefinitionContract
{
    /**
     * @param  class-string<ScriptStatement|ScriptTrigger>|null  $implementation
     * @param  list<ScriptEffect>  $effects
     */
    private function __construct(
        public readonly string $token,
        public readonly KeywordCategory $category,
        public readonly SyntaxForm $form,
        public readonly string $documentation,
        public readonly string|null $implementation,
        public readonly array $effects = [],
    ) {}

    public static function structure(string $token, SyntaxForm $form, string $documentation): self
    {
        return new self($token, KeywordCategory::Structure, $form, $documentation, null);
    }

    /**
     * @param  class-string<ScriptTrigger>  $implementation
     */
    public static function trigger(string $token, string $implementation): self
    {
        return new self($token, KeywordCategory::Trigger, SyntaxForm::Trigger, 'Run on this trigger.', $implementation);
    }

    public static function negation(): self
    {
        return new self('NOT', KeywordCategory::Operator, SyntaxForm::Negation, 'Negate a boolean member.', null);
    }

    /**
     * @param  class-string<ScriptStatement>  $implementation
     * @param  list<ScriptEffect>  $effects
     */
    public static function statement(
        string $token,
        SyntaxForm $form,
        string $implementation,
        string $documentation,
        array $effects = [],
    ): self {
        return new self($token, KeywordCategory::Statement, $form, $documentation, $implementation, $effects);
    }

    public function token(): string
    {
        return $this->token;
    }
}
