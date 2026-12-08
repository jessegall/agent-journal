<?php

declare(strict_types=1);

namespace App\Http\Resolvers;

use App\Http\Requests\Processes\EditRuleDeclarationRequest;
use App\Shell\Declarations\RuleDeclarationReader;
use App\Shell\Dtos\DeclaredProposal;
use App\Shell\Exceptions\DeclarationInvalid;
use App\Support\Resolver\AbstractResolver;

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
