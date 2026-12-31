<?php

declare(strict_types=1);

namespace App\Http\Passwords;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What the browser gets in place of an answer when an action needs the password first: the id of the kept request and
 * the words of the dialog.
 */
#[TypeScript]
final class PasswordQuestionData extends JournalData
{
    /**
     * @param  string  $id
     * @param  string  $title
     * @param  string  $action
     * @param  string  $passwordLabel
     * @param  string  $submit
     */
    public function __construct(
        public readonly string $id,
        public readonly string $title,
        public readonly string $action,
        public readonly string $passwordLabel,
        public readonly string $submit,
    ) {}

    /**
     * The question about the kept request, with the name of its action.
     */
    public static function about(string $keptId, string $action): self
    {
        return self::from([
            'id' => $keptId,
            'title' => __('core.passwords.title'),
            'action' => $action,
            'passwordLabel' => __('core.passwords.password_label'),
            'submit' => __('core.passwords.submit'),
        ]);
    }
}
