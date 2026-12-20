import type { IconName } from "@components/icon/iconShapes";
import { translate } from "@shared/translate";

/** What can be done to chosen words. */
export interface TextMark {
    name: "bold" | "italic" | "strike" | "code";
    icon: IconName;
    label: string;
}

export const TEXT_MARKS: TextMark[] = [
    { name: "bold", icon: "bold", label: translate("core.frontend.editor.marks.bold") },
    { name: "italic", icon: "italic", label: translate("core.frontend.editor.marks.italic") },
    { name: "strike", icon: "strike", label: translate("core.frontend.editor.marks.strike") },
    { name: "code", icon: "code", label: translate("core.frontend.editor.marks.code") },
];
