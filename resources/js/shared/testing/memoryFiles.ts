/** Stands in for the file storage of the browser: what is kept, and whether the browser refuses to keep more. */
export const memoryFiles = {
    kept: new Map<string, File[]>(),
    isRefused: false,

    async keepFiles(key: string, files: File[]): Promise<boolean> {
        if (files.length === 0) memoryFiles.kept.delete(key);
        else if (!memoryFiles.isRefused) memoryFiles.kept.set(key, files);

        return files.length === 0 || !memoryFiles.isRefused;
    },

    async readFiles(key: string): Promise<File[]> {
        return memoryFiles.kept.get(key) ?? [];
    },

    async forgetFiles(key: string): Promise<void> {
        memoryFiles.kept.delete(key);
    },

    async forgetFilesBefore(): Promise<void> {},

    async forgetAllFiles(): Promise<void> {
        memoryFiles.kept.clear();
    },
};
