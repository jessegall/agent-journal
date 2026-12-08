<?php

declare(strict_types=1);

namespace Domain\Problems\Resolvers;

use App\Actors\ActorReference;
use App\Messages\Models\Message;
use App\Support\Data\RecordIdentity;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Domain\Problems\Dtos\Support\HandoffSelection;
use Domain\Problems\Models\Problem;
use PhpOption\Option;

/**
 * Whether the message is a problem handoff sent to the reader.
 *
 * @extends AbstractResolver<bool>
 */
final class HandoffMessageResolver extends AbstractResolver
{
    /**
     * @param  ProblemResolver<Option<Problem>>  $problem
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Scoped(ProblemResolver::HANDED_TO), Scoped(ProblemResolver::WITH_MESSAGE)]
        private readonly ProblemResolver $problem,

    ) {}

    /**
     * The resolver of whether this message handed a problem to the reader.
     */
    public static function of(ActorReference $reader, string $messageId): self
    {
        $message = new RecordIdentity(Message::linkType(), $messageId);
        $selection = new HandoffSelection($reader, $message);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    protected function resolveValue(): bool
    {
        return $this->problem->exists();
    }
}
