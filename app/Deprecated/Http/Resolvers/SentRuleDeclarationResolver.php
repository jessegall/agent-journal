<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Resolvers;

use App\Deprecated\Http\Requests\Processes\EditRuleDeclarationRequest;
use App\Deprecated\Shell\Declarations\RuleDeclarationReader;
use App\Deprecated\Shell\Dtos\DeclaredProposal;
use App\Deprecated\Shell\Exceptions\DeclarationInvalid;
use App\Deprecated\Support\Resolver\AbstractResolver;

/**
 * The one rule declaration an edit sends, read from the request's declaration file.
 *
 * @extends AbstractResolver<DeclaredProposal>
 */
final class SentRuleDeclarationResolver extends AbstractResolver
{
    public function __construct(
        private readonly EditRuleDeclarationRequest $request,
        private readonly RuleDeclarationReader $declarations,
    ) {}

    /**
     * @throws DeclarationInvalid when the file is no declaration, or holds other than one
     */
    protected function resolveValue(): DeclaredProposal
    {
        $text = $this->request->declaration();

        return $this->declarations->readSentFile($text);
    }
}
