async function waitForChange() {
    await new Promise((resolve) => setTimeout(resolve, 600));
    await new Promise((resolve) => setTimeout(resolve, 0));
    await new Promise((resolve) => setTimeout(resolve));
    await vi.advanceTimersByTimeAsync(600);
    // setTimeout(resolve, 600);
    return "setTimeout(resolve, 600)";
}
