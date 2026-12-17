/**
 * Opens a tab for the sign-in page while the page's address is not known yet, showing a spinner and the line until it
 * is; null when the browser refused the tab.
 */
export function openSignInTab(line: string): Window | null {
    const tab = window.open("", "_blank");

    if (tab) showWaiting(tab.document, line);

    return tab;
}

/**
 * Draws the spinner and the line on the waiting tab.
 */
function showWaiting(page: Document, line: string): void {
    const style = page.createElement("style");
    const spinner = page.createElement("div");
    const text = page.createElement("p");

    style.textContent = WAITING_STYLE;
    spinner.className = "spinner";
    text.textContent = line;
    page.title = line;
    page.head.append(style);
    page.body.append(spinner, text);
}

const WAITING_STYLE = [
    "body { margin: 0; height: 100vh; display: flex; flex-direction: column; gap: 16px; align-items: center;",
    "justify-content: center; background: #111; color: #aaa; font: 14px system-ui, sans-serif; }",
    ".spinner { width: 24px; height: 24px; border: 2px solid #333; border-top-color: #ddd; border-radius: 50%;",
    "animation: spin 0.8s linear infinite; }",
    "@keyframes spin { to { transform: rotate(360deg); } }",
].join(" ");
