export type NoteLineData = { readonly key: string; readonly text: string; readonly isDone: boolean };
export type NoteGroupData = { readonly title: string; readonly lines: NoteLineData[] };
