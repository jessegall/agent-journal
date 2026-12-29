<?php

declare(strict_types=1);

namespace Domain\Instructions\Http\Requests;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Instructions\Contracts\InstructionComposer;
use App\Engine\Instructions\Dto\Instruction;
use App\Engine\Options\Option;
use Domain\Instructions\Models\ShippedInstruction;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The request of the page about one piece of instructions the journal or a domain ships.
 */
#[Scoped]
final class ShippedInstructionRequest extends FormRequest
{
    /**
     * A page request has no input of its own to check.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }

    /**
     * The shipped piece the address names; not found when nothing ships it.
     */
    public function piece(): Instruction
    {
        return once($this->namedPiece(...));
    }

    /**
     * The journal's record of the piece the address names; none before the piece has one.
     *
     * @return Option<ShippedInstruction>
     */
    public function record(): Option
    {
        return once($this->storedRecord(...));
    }

    /**
     * @return Option<ShippedInstruction>
     */
    private function storedRecord(): Option
    {
        return ShippedInstruction::query()->shippedAs($this->piece()->key)->option();
    }

    /**
     * The piece with the key of the address, among all that is shipped.
     */
    private function namedPiece(): Instruction
    {
        $key = $this->route('piece');
        $actor = $this->container->make(CurrentActor::class)->actor();
        $pieces = $this->container->make(InstructionComposer::class)->shippedPieces($actor);
        $named = array_find($pieces, static fn (Instruction $piece): bool => $piece->key === $key);

        return Option::fromValue($named)->getOrThrow(new NotFoundHttpException());
    }
}
