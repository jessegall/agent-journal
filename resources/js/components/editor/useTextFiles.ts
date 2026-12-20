import { useHttp } from "@inertiajs/vue3";
import type { Editor } from "@tiptap/core";
import { ref } from "vue";
import { insertFile, rememberPosition } from "@shared/textFiles";
import { translate } from "@shared/translate";
import type { TextFileData } from "@generated/types/core";

/**
 * Sends the pictures and files of a text one after another and puts each where the cursor stood.
 */
export function useTextFiles(editor: () => Editor | undefined, href: () => string | null) {
    const line = ref<string | null>(null);
    const request = useHttp<{ file: File | null }, TextFileData>({ file: null });

    let waiting = Promise.resolve();

    function add(files: File[]): void {
        waiting = files.reduce((before, file) => before.then(() => send(file)), waiting);
    }

    async function send(file: File): Promise<void> {
        const address = href();
        const current = editor();

        if (!address || !current) return;

        const position = rememberPosition(current);

        line.value = translate("core.frontend.editor.files.adding", { name: file.name });
        request.file = file;

        try {
            const added = await request.post(address);

            line.value = null;
            if (!current.isDestroyed) insertFile(current, added, position.take());
        } catch {
            position.take();
            line.value = request.errors.file ?? translate("core.frontend.editor.files.failed", { name: file.name });
        }
    }

    /** Takes the line about a file that was not added away, once the writing goes on. */
    function forget(): void {
        if (!request.processing) line.value = null;
    }

    return { line, add, forget };
}
