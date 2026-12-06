import type { RecordMenuTargetData } from "@generated/types/shell";

/** The window event a context menu item that opens a dialog sends, for the page that shows the record to answer. */
export const CONTEXT_DIALOG_EVENT = "journal:context-dialog";

/** What a dialog item asks for: the dialog's key, such as message.reply, and the record surface it was chosen on. */
export type ContextDialogDetail = { key: string; target: { target: RecordMenuTargetData; element: HTMLElement } };
