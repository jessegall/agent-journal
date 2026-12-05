import type { FormDataType } from "@inertiajs/core";
import { useHttp } from "@inertiajs/vue3";
import { ref } from "vue";

export type IssuedCommand = { attemptId: string; codeLine: string; expiresAt: string };

/**
 * A one-time command asked for over its own no-store request, never a page visit, and kept in this tab's memory only:
 * no page prop, history entry or store ever holds its code. A new command replaces the one before it.
 */
export function useIssuedCommand<TForm extends FormDataType<TForm>>(form: TForm) {
    const issued = ref<IssuedCommand | null>(null);
    const issuing = useHttp<TForm>(form);

    /** Asks the address for a command; whether one came back, after the issued callback has run. */
    async function issue(url: string, onIssued: () => void): Promise<boolean> {
        try {
            await issuing.post(url, {
                onSuccess: (command: unknown) => {
                    issued.value = command as IssuedCommand;
                    onIssued();
                },
            });

            return true;
        } catch {
            return false;
        }
    }

    return { issued, issuing, issue };
}
