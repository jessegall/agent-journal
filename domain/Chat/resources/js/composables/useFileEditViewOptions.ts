import { computed } from "vue";
import { translate } from "@shared/translate";
import { useViewOption } from "@shared/useViewOption";

/** Provides the saved defaults and line mode for a file edits view. */
export function useFileEditViewOptions(surface: "panel" | "subagent") {
    const { chosen: opening, option: openingOption } = useViewOption(
        `chat-file-edits:${surface}:opening`,
        translate("chat.frontend.display.file_edit_view.files"),
        [
            { value: "closed", label: translate("chat.frontend.display.file_edit_view.closed") },
            { value: "open", label: translate("chat.frontend.display.file_edit_view.open") },
        ],
    );
    const { chosen: lines, option: linesOption } = useViewOption(
        `chat-file-edits:${surface}:lines`,
        translate("chat.frontend.display.file_edit_view.lines"),
        [
            { value: "changed", label: translate("chat.frontend.display.file_edit_view.changed_lines") },
            { value: "whole", label: translate("chat.frontend.display.file_edit_view.whole_file") },
        ],
    );

    return {
        openByDefault: computed(() => opening.value === "open"),
        showsWholeFile: computed(() => lines.value === "whole"),
        options: computed(() => [openingOption.value, linesOption.value]),
    };
}
