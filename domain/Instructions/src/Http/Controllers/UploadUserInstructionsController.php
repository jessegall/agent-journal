<?php

declare(strict_types=1);

namespace Domain\Instructions\Http\Controllers;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Responses\Contracts\PageActionResponder;
use Domain\Instructions\Commands\CreateUserInstruction\CreateUserInstructionCommand;
use Domain\Instructions\Data\CreateUserInstructionData;
use Domain\Instructions\Http\Requests\UploadUserInstructionsRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

/**
 * Makes one piece of instructions of each uploaded Markdown file; a file that is not one, or is refused, is named and the
 * others stay.
 */
final readonly class UploadUserInstructionsController
{
    /**
     * The extension.
     */
    private const string EXTENSION = 'md';

    public function __construct(private CommandBus $commands, private PageActionResponder $responder) {}

    /**
     * Creates the pieces and goes back with what was created and what was refused.
     */
    public function __invoke(UploadUserInstructionsRequest $request): RedirectResponse
    {
        $refused = [];

        foreach ($request->uploads() as $file) {
            $refusal = $this->refusalOf($file);

            if ($refusal->isDefined()) {
                $refused[] = $refusal->get();
            }
        }

        if ($refused !== []) {
            throw ValidationException::withMessages(['files' => implode(' ', $refused)]);
        }

        return $this->responder->backWithNotice(__('instructions.upload.done'));
    }

    /**
     * Creates the piece of the file; why it was not created, naming the file, when it was refused.
     *
     * @param  UploadedFile  $file
     * @return Option<string>
     */
    private function refusalOf(UploadedFile $file): Option
    {
        $name = $file->getClientOriginalName();

        $extension = strtolower($file->getClientOriginalExtension());
        $isMarkdown = $extension === self::EXTENSION;

        if (! $isMarkdown) {
            return Option::fromValue(__('instructions.upload.not_markdown', ['file' => $name]));
        }

        try {
            $data = CreateUserInstructionData::validateAndCreate([
                'name' => pathinfo($name, PATHINFO_FILENAME),
                'body' => (string) $file->get(),
            ]);

            $this->commands->dispatch(new CreateUserInstructionCommand($data));
        } catch (ValidationException $refusal) {
            return Option::fromValue(__('instructions.upload.refused', [
                'file' => $name,
                'reason' => $refusal->getMessage(),
            ]));
        }

        return new None();
    }
}
