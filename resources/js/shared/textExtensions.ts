import type { AnyExtension } from "@tiptap/core";
import Image from "@tiptap/extension-image";
import { TaskItem, TaskList } from "@tiptap/extension-list";
import { TableKit } from "@tiptap/extension-table";
import { Markdown } from "@tiptap/markdown";
import StarterKit from "@tiptap/starter-kit";

/**
 * Every block and mark a text can hold, in an editor and in what it writes.
 */
export const TEXT_EXTENSIONS: AnyExtension[] = [
    StarterKit.configure({ link: { openOnClick: false } }),
    Markdown,
    TableKit.configure({ table: { renderWrapper: true } }),
    TaskList,
    TaskItem.configure({ nested: true }),
    Image,
];
