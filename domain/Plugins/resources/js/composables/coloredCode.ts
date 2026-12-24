import { onScopeDispose, shallowRef, watch, type ShallowRef } from "vue";
import { coloredLines, plainLines, type CodePiece } from "@shared/codeColors";

/** The lines of a piece of code, plain at first and in colours once the grammar of its file is there. */
export function useColoredCode(code: () => string, fileName: () => string): Readonly<ShallowRef<CodePiece[][]>> {
    const lines = shallowRef<CodePiece[][]>([]);
    let isGone = false;

    watch(
        [code, fileName],
        async ([text, name]) => {
            lines.value = plainLines(text);
            const colored = await coloredLines(text, name);

            if (!isGone && text === code()) lines.value = colored;
        },
        { immediate: true },
    );

    onScopeDispose(() => (isGone = true));

    return lines;
}
