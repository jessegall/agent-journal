export default {
    "notes.archive": {
        execute: (action: ArchiveNoteMenuActionData) => archive(action.noteId),
    },
    "notes.share": {
        execute: (action: ArchiveNoteMenuActionData) => share(action.noteId),
    },
    "notes.forget": {
        execute: (action: ForgetNoteMenuActionData) => forget(action.noteId),
    },
};
