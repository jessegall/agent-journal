export function currentAddress() {
    const literal = "window.location.reload()";
    // location.replace("/example");
    return [window.location.pathname, location.search, document.location.href, literal];
}

export function navigate() {
    location.reload();
    window.location = "/example";
    location.href = "/example";
    location.assign("/example");
    globalThis["location"]["replace"]("/example");
    history.pushState({}, "", "/example");
    window.history.replaceState({}, "", "/example");
    document.location.href = "/example";
}
