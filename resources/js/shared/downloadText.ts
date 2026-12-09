/** Saves the text as a plain text file of the name, through the browser's own download. */
export function downloadText(text: string, fileName: string): void {
    const address = URL.createObjectURL(new Blob([text], { type: "text/plain" }));
    const link = document.createElement("a");
    link.href = address;
    link.download = fileName;
    link.click();
    URL.revokeObjectURL(address);
}
