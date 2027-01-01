import type { IconStatus } from "@/generated/types/core";

/** The icons drawn by hand, each in a box of 16 px with lines of 1.4 px. */
export const SHAPES = {
    "journal-filled":
        '<path d="M4 1.2h.5v13.6H4a1.9 1.9 0 0 1-1.9-1.9V3.1A1.9 1.9 0 0 1 4 1.2ZM5.9 1.2h6.4a1.6 1.6 0 0 1 1.6 1.6v10.4a1.6 1.6 0 0 1-1.6 1.6H5.9ZM8 4.2v2.2h3.9V4.2Z" fill-rule="evenodd" fill="currentColor" stroke="none"/>',
    "pencil-filled":
        '<path d="M10.9 1.9a1.6 1.6 0 0 1 2.3 0l.9.9a1.6 1.6 0 0 1 0 2.3L12.9 6.3 9.7 3.1ZM8.7 4.1l3.2 3.2-6.7 6.7-3.9.7.7-3.9Z" fill="currentColor" stroke="none"/>',
    "plug-filled":
        '<path d="M4.5 1.2h2v3.3h-2zM9.5 1.2h2v3.3h-2zM2.8 5.5h10.4v2.2a5.2 5.2 0 0 1-4.2 5.1v2.2H7v-2.2a5.2 5.2 0 0 1-4.2-5.1Z" fill="currentColor" stroke="none"/>',
    command:
        '<path d="M6 6h4v4H6zM6 6V4.5A1.5 1.5 0 1 0 4.5 6H6M10 6V4.5A1.5 1.5 0 1 1 11.5 6H10M6 10v1.5A1.5 1.5 0 1 1 4.5 10H6M10 10v1.5a1.5 1.5 0 1 0 1.5-1.5H10"/>',
    plug: '<path d="M6 2v3M10 2v3M4.5 5h7v2.5a3.5 3.5 0 0 1-7 0zM8 11v3"/>',
    page: '<path d="M4 2.5h8A1.5 1.5 0 0 1 13.5 4v8a1.5 1.5 0 0 1-1.5 1.5H4A1.5 1.5 0 0 1 2.5 12V4A1.5 1.5 0 0 1 4 2.5ZM2.5 5.5h11M5 8.5h6M5 11h3.5"/>',
    document: '<path d="M4 1.8h5.5L12.5 5v9.2H4V1.8ZM9.5 1.8V5h3M6 8.5h4M6 11h4"/>',
    report: '<path d="M5.5 2.5h5v2h-5zM5.5 3.5H3.5v10.5h9V3.5h-2M6 9l1.4 1.4L10 7.8"/>',
    image: '<rect x="2" y="2.8" width="12" height="10.4" rx="1.6"/><circle cx="5.4" cy="6.1" r="1.1"/><path d="m2.4 11.6 3.4-3 2.4 2.1 2.6-2.8 2.9 2.9"/>',
    file: '<path d="M4 1.8h5.5L12.5 5v9.2H4V1.8ZM9.5 1.8V5h3M7 8.3 5.6 9.8 7 11.3M9.3 8.3l1.4 1.5-1.4 1.5"/>',
    "sidebar-collapse":
        '<path d="M4 3h8a1.5 1.5 0 0 1 1.5 1.5v7A1.5 1.5 0 0 1 12 13H4a1.5 1.5 0 0 1-1.5-1.5v-7A1.5 1.5 0 0 1 4 3ZM6.5 3v10M11 6.3 9.3 8l1.7 1.7"/>',
    "sidebar-expand":
        '<path d="M4 3h8a1.5 1.5 0 0 1 1.5 1.5v7A1.5 1.5 0 0 1 12 13H4a1.5 1.5 0 0 1-1.5-1.5v-7A1.5 1.5 0 0 1 4 3ZM6.5 3v10M9.3 6.3 11 8 9.3 9.7"/>',
    "sign-out": '<path d="M6.5 2.5h-3v11h3M10 5l3 3-3 3M13 8H6.5"/>',
    keyboard:
        '<path d="M3 4h10a.5.5 0 0 1 .5.5v7a.5.5 0 0 1-.5.5H3a.5.5 0 0 1-.5-.5v-7A.5.5 0 0 1 3 4ZM5 6.6h.01M7 6.6h.01M9 6.6h.01M11 6.6h.01M5.5 9.4h5"/>',
    sun: '<path d="M5.5 8a2.5 2.5 0 1 0 5 0a2.5 2.5 0 1 0-5 0M8 1.8v1.4M8 12.8v1.4M1.8 8h1.4M12.8 8h1.4M3.6 3.6l1 1M11.4 11.4l1 1M3.6 12.4l1-1M11.4 4.6l1-1"/>',
    moon: '<path d="M13 9.6A5.5 5.5 0 0 1 6.4 3a5.5 5.5 0 1 0 6.6 6.6Z"/>',
    monitor: '<path d="M2.5 3.5h11v7.5h-11zM6 13.5h4M8 11v2.5"/>',
    "account-caret": '<path d="M5.5 6 8 3.5 10.5 6M5.5 10 8 12.5 10.5 10"/>',
    home: '<path d="M2.5 7.5L8 2.75l5.5 4.75v6.25h-3.75v-4h-3.5v4H2.5V7.5Z"/>',
    todos: '<circle cx="8" cy="8" r="5.75"/><path d="M5.6 8.1l1.7 1.7 3.2-3.5"/>',
    flag: '<path d="M4 14V2.5M4 3h7.5l-1.5 2.75 1.5 2.75H4"/>',
    lines: '<path d="M3 3.5h10M3 8h10M3 12.5h6"/>',
    note: '<path d="M3 3h10v6.5L9.5 13H3zM13 9.5H9.5V13M5.5 6h5M5.5 8.5h2.5"/>',
    tag: '<path d="M2.5 3.3v4.2l6.2 6.2 5-5-6.2-6.2H3.3a.8.8 0 0 0-.8.8Z"/><circle cx="5.4" cy="5.4" r=".8"/>',
    docs: '<path d="M4 1.8h5.5L12.5 5v9.2H4V1.8Z"/><path d="M9.5 1.8V5h3"/>',
    search: '<circle cx="7" cy="7" r="4.25"/><path d="M10.25 10.25L13.5 13.5"/>',
    settings:
        '<path d="M2.75 5h3.5M9.75 5h3.5M2.75 11h1.5M7.75 11h5.5"/><circle cx="8" cy="5" r="1.75"/><circle cx="6" cy="11" r="1.75"/>',
    bell: '<path d="M4.5 11V7.5a3.5 3.5 0 0 1 7 0V11l1 1.5h-9z"/><path d="M6.8 13.5a1.3 1.3 0 0 0 2.4 0"/>',
    close: '<path d="M4 4l8 8M12 4l-8 8"/>',
    "match-case": '<path d="M1.5 12 4.5 4l3 8M2.6 9.3h3.8M14 7.5V12M14 9.7a2.2 2.2 0 1 0-4.4 0 2.2 2.2 0 1 0 4.4 0Z"/>',
    "whole-word":
        '<path d="M1.5 12.5V14h13v-1.5M6.6 6v4.4M6.6 8.2a2.2 2.2 0 1 0-4.4 0 2.2 2.2 0 1 0 4.4 0ZM9.4 3v7.4M9.4 8.2a2.2 2.2 0 1 0 4.4 0 2.2 2.2 0 1 0-4.4 0Z"/>',
    regex: '<path d="M11 2.5v6M8.4 4l5.2 3M13.6 4 8.4 7M3.2 10.8h2v2h-2z"/>',
    enter: '<path d="M13 3.5v3.7A1.8 1.8 0 0 1 11.2 9H3.5M6.3 6.2 3.5 9l2.8 2.8"/>',
    "stop-filled": '<rect x="4" y="4" width="8" height="8" rx="2" fill="currentColor" stroke="none"/>',
    plus: '<path d="M8 3.5v9M3.5 8h9"/>',
    arrow: '<path d="M3.5 8h9M9 4.5L12.5 8 9 11.5"/>',
    back: '<path d="M12.5 8h-9M7 4.5L3.5 8 7 11.5"/>',
    caret: '<path d="M5 6.5l3 3 3-3"/>',
    warn: '<path d="M8 2.6 14 13H2zM8 6.6v3.2M8 11.6v.1"/>',
    user: '<circle cx="8" cy="5.4" r="2.5"/><path d="M3.2 13.4c.4-2.6 2.2-4 4.8-4s4.4 1.4 4.8 4"/>',
    users: '<circle cx="6" cy="5.5" r="2.2"/><path d="M2.2 13c.4-2.2 1.9-3.5 3.8-3.5s3.4 1.3 3.8 3.5"/><circle cx="11.2" cy="6" r="1.8"/><path d="M11 9.6c1.6 0 2.8 1.1 3.1 3"/>',
    userplus:
        '<circle cx="6.5" cy="5.5" r="2.4"/><path d="M2 13.2c.4-2.4 2.1-3.7 4.5-3.7s4.1 1.3 4.5 3.7M12.5 4.5v4M10.5 6.5h4"/>',
    stop: '<rect x="4.5" y="4.5" width="7" height="7" rx="1.2"/>',
    fill: '<path d="M3 9V3h6M13 7v6H7"/>',
    restore: '<path d="M7 3v4H3M9 13V9h4"/>',
    float: '<rect x="2.5" y="4.5" width="9" height="9" rx="1.5"/><path d="M8 2.5h5.5V8M13.5 2.5 8 8"/>',
    dot: '<circle cx="8" cy="8" r="2.5"/>',
    info: '<circle cx="8" cy="8" r="5.75"/><path d="M8 7.3v3.4"/><path d="M8 5.1v.1"/>',
    tick: '<path d="M3.8 8.3l2.6 2.6 5.8-6.1"/>',
    phone: '<rect x="4.5" y="1.5" width="7" height="13" rx="1.6"/><path d="M7 12.2h2"/>',
    activity: '<path d="M1.5 8h3l1.5-4 3 8 1.5-4h4"/>',
    start: '<path d="M5.5 3.8v8.4L12 8z" stroke-linejoin="round"/>',
    power: '<path d="M8 2v6"/><path d="M4.5 4.2a5 5 0 1 0 7 0"/>',
    dots: '<circle cx="3.5" cy="8" r="1.3" fill="currentColor" stroke="none"/><circle cx="8" cy="8" r="1.3" fill="currentColor" stroke="none"/><circle cx="12.5" cy="8" r="1.3" fill="currentColor" stroke="none"/>',
    list: '<path d="M3 3.5h10M3 8h10M3 12.5h6"/>',
    sequence:
        '<circle cx="3.5" cy="4" r="1.5"/><circle cx="3.5" cy="12" r="1.5"/><path d="M3.5 5.5v5M6.5 4h7M6.5 12h7M6.5 8h5"/>',
    scheme: '<circle cx="8" cy="8" r="5.75"/><path d="M8 2.25a5.75 5.75 0 0 1 0 11.5z" fill="currentColor" stroke="none"/>',
    narrow: '<path d="M2.6 6.2h3.6V2.6M13.4 6.2H9.8V2.6M2.6 9.8h3.6v3.6M13.4 9.8H9.8v3.6"/>',
    wide: '<path d="M6.2 2.6H2.6v3.6M9.8 2.6h3.6v3.6M6.2 13.4H2.6V9.8M9.8 13.4h3.6V9.8"/>',
    "slide-up": '<rect x="2.5" y="2.5" width="11" height="11" rx="1.5"/><path d="M5.5 9.5 8 7l2.5 2.5"/>',
    "slide-down": '<rect x="2.5" y="2.5" width="11" height="11" rx="1.5"/><path d="M5.5 6.5 8 9l2.5-2.5"/>',
    bold: '<path d="M4.5 3h4a2.5 2.5 0 0 1 0 5h-4zM4.5 8h4.75a2.5 2.5 0 0 1 0 5H4.5z"/>',
    italic: '<path d="M7 3h4.5M4.5 13H9M9.5 3l-3 10"/>',
    strike: '<path d="M3 8h10M11 4.75C10.4 3.6 9.4 3 8 3 6.2 3 5 3.9 5 5.25M5 11.25C5.6 12.4 6.6 13 8 13c1.8 0 3-.9 3-2.25"/>',
    code: '<path d="m5.5 4.5-3.5 3.5 3.5 3.5M10.5 4.5 14 8l-3.5 3.5"/>',
    link: '<path d="M6.5 9.5l3-3M7.5 4.5 8.75 3.25a2.83 2.83 0 0 1 4 4L11.5 8.5M8.5 11.5l-1.25 1.25a2.83 2.83 0 0 1-4-4L4.5 7.5"/>',
    heading: '<path d="M4 3v10M12 3v10M4 8h8"/>',
    quote: '<path d="M3 3v10M6.5 5H13M6.5 8H13M6.5 11H10"/>',
    mention: '<circle cx="8" cy="8" r="2.5"/><path d="M10.5 5.5v3.25a1.75 1.75 0 0 0 3.5 0V8a6 6 0 1 0-2.4 4.8"/>',
    chevron: '<path d="M6 3.5 10.5 8 6 12.5"/>',
    "chevron-back": '<path d="M10 3.5 5.5 8l4.5 4.5"/>',
    "chevron-down": '<path d="M3.5 6 8 10.5 12.5 6"/>',
    "chevron-up": '<path d="M3.5 10.5 8 6l4.5 4.5"/>',
    speech: '<path d="M2.5 3h11v7.5H8L5 13v-2.5H2.5z"/>',
    agents: '<circle cx="6" cy="5.5" r="2"/><path d="M2.5 13a3.5 3.5 0 0 1 7 0"/><path d="M10.5 3.8a2 2 0 0 1 0 3.4"/><path d="M11.5 9.8a3.5 3.5 0 0 1 2 3.2"/>',
    unassigned: '<circle cx="8" cy="8" r="5.5" stroke-dasharray="2.4 1.92"/>',
    "id-card":
        '<rect x="1.8" y="3.2" width="12.4" height="9.6" rx="1.4"/><circle cx="5.6" cy="6.8" r="1.3"/><path d="M3.6 10.6c.4-.8 1.1-1.2 2-1.2s1.6.4 2 1.2M9.3 6.7h2.7M9.3 9.6h2.7"/>',
    dashboard: '<path d="M3 3h4v4H3zM9 3h4v4H9zM3 9h4v4H3zM9 9h4v4H9z"/>',
    grid: '<rect x="2.5" y="2.5" width="4.5" height="4.5" rx="1"/><rect x="9" y="2.5" width="4.5" height="4.5" rx="1"/><rect x="2.5" y="9" width="4.5" height="4.5" rx="1"/><rect x="9" y="9" width="4.5" height="4.5" rx="1"/>',
    layout: '<rect x="2.5" y="3" width="11" height="10" rx="1.5"/><path d="M9 3v10M9 8h4.5"/>',
    "pop-out":
        '<path d="M9.5 2.5h4v4M13.5 2.5L8.5 7.5"/><path d="M12 9.5v3a1 1 0 0 1-1 1H3.5a1 1 0 0 1-1-1V5a1 1 0 0 1 1-1h3"/>',
    window: '<rect x="3.5" y="3.5" width="9" height="9" rx="1.5"/>',
    accounts: '<circle cx="5.3" cy="5.3" r="3"/><path d="m7.4 7.4 5.8 5.8m-2.7-2.7 1.7-1.7m0 3.4 1.7-1.7"/>',
    connections:
        '<rect x="2.5" y="3" width="11" height="7.5" rx="1.2"/><path d="M1.5 13h13M8 5v3M6.5 6.5 8 8l1.5-1.5"/>',
    trash: '<path d="M3 4.5h10M6.4 4.5V3h3.2v1.5M4.4 4.5l.7 8.5h5.8l.7-8.5"/>',
    download: '<path d="M8 2.5v7.5M5 7l3 3 3-3"/><path d="M3 11v2h10v-2"/>',
    upload: '<path d="M8 10V2.5M5 5.5l3-3 3 3"/><path d="M3 11v2h10v-2"/>',
    columns: '<rect x="2.5" y="3" width="11" height="10" rx="1.5"/><path d="M8 3v10"/>',
    rows: '<rect x="2.5" y="3" width="11" height="10" rx="1.5"/><path d="M2.5 8h11"/>',
    tab: '<path d="M2.5 5.5h11V13h-11zM2.5 5.5V3h5v2.5"/>',
    minimize: '<path d="M4 8h8"/>',
    appearance:
        '<path d="M2.25 8a5.75 5.75 0 1 0 11.5 0a5.75 5.75 0 1 0-11.5 0"/><path d="M8 2.25a5.75 5.75 0 0 1 0 11.5z" fill="currentColor" stroke="none"/>',
    dock: '<rect x="2.5" y="3" width="11" height="10" rx="1.5"/><path d="M8 5.5V10M5.8 7.8 8 10l2.2-2.2"/>',
    pencil: '<path d="M10.6 2.8l2.6 2.6-7.4 7.4-3.3.7.7-3.3z"/><path d="M9.2 4.2l2.6 2.6"/>',
    star: '<path d="M8 1.9l1.85 3.8 4.15.6-3 2.95.7 4.15L8 11.45 4.3 13.4l.7-4.15-3-2.95 4.15-.6Z" stroke-linejoin="round"/>',
    "star-filled":
        '<path d="M8 1.9l1.85 3.8 4.15.6-3 2.95.7 4.15L8 11.45 4.3 13.4l.7-4.15-3-2.95 4.15-.6Z" fill="currentColor" stroke-linejoin="round"/>',
    grip: '<circle cx="6" cy="4" r="1" fill="currentColor" stroke="none"/><circle cx="10" cy="4" r="1" fill="currentColor" stroke="none"/><circle cx="6" cy="8" r="1" fill="currentColor" stroke="none"/><circle cx="10" cy="8" r="1" fill="currentColor" stroke="none"/><circle cx="6" cy="12" r="1" fill="currentColor" stroke="none"/><circle cx="10" cy="12" r="1" fill="currentColor" stroke="none"/>',
    bolt: '<path d="M9 1.5L3.5 9H8l-1 5.5L12.5 7H8l1-5.5z"/>',
    chip: '<rect x="4" y="4" width="8" height="8" rx="1.2"/><path d="M6.5 6.5h3v3h-3zM6 1.8V4M10 1.8V4M6 12v2.2M10 12v2.2M1.8 6H4M1.8 10H4M12 6h2.2M12 10h2.2"/>',
    ram: '<rect x="1.8" y="4.5" width="12.4" height="6" rx="1"/><path d="M4.5 6.6v1.8M7 6.6v1.8M9.5 6.6v1.8M12 6.6v1.8M4 10.5v1.8M8 10.5v1.8M12 10.5v1.8"/>',
    journal: '<rect x="3.5" y="1.8" width="9.5" height="12.4" rx="1.2"/><path d="M6 1.8v12.4M8.3 5h2.4M8.3 7.5h2.4"/>',
    knot: '<path d="M8 2.2c2.6 0 4 1.6 4 3.3S10.4 8 8 8 4 9.4 4 10.8s1.4 3 4 3 4-1.4 4-3-1.4-2.8-4-2.8-4-1.3-4-2.5 1.4-3.3 4-3.3Z"/>',
    reply: '<path d="M6.5 3.5 2.5 7.5l4 4"/><path d="M2.5 7.5h6.2a4.3 4.3 0 0 1 4.3 4.3v.7"/>',
    smile: '<circle cx="8" cy="8" r="5.75"/><path d="M5.6 9.4a2.9 2.9 0 0 0 4.8 0"/><path d="M6 6.4v.1M10 6.4v.1"/>',
    pin: '<path d="M6 2.5h4l-.6 3.4 2.1 2.1H4.5l2.1-2.1ZM8 8v5.5"/>',
    term: '<rect x="2" y="3" width="12" height="10" rx="1.5"/><path d="M4.6 6.4 6.8 8.5 4.6 10.6M8.4 10.6h3"/>',
    help: '<circle cx="8" cy="8" r="5.75"/><path d="M6.3 6.4a1.8 1.8 0 1 1 2.6 1.6c-.6.3-.9.7-.9 1.3"/><path d="M8 11.2v.1"/>',
    warning: '<path d="M8 2.6 14 13H2zM8 6.6v3.2M8 11.6v.1" stroke-linejoin="round"/>',
    alert: '<circle cx="8" cy="8" r="5.75"/><path d="M8 4.8v3.8M8 11v.1"/>',
    book: '<path d="M8 4.3C6.8 3.4 5 3.1 2.5 3.3v9.2c2.5-.2 4.3.1 5.5 1 1.2-.9 3-1.2 5.5-1V3.3C11 3.1 9.2 3.4 8 4.3Z"/><path d="M8 4.3v9.2"/>',
    books: '<path d="M3 3v10M6 3v10M9.2 3.2l3.6 9.6"/>',
    lock: '<rect x="3.5" y="7" width="9" height="6.5" rx="1.2"/><path d="M5.5 7V5a2.5 2.5 0 0 1 5 0v2"/>',
    toolbox: '<rect x="2" y="5" width="12" height="8.5" rx="1.5"/><path d="M5.5 5V3.5h5V5M2 8.5h12"/>',
    layers: '<path d="M8 2 14 5 8 8 2 5z"/><path d="M2 8l6 3 6-3M2 11l6 3 6-3"/>',
    folder: '<path d="M2 4.2h4l1.2 1.5H14v7H2z"/>',
    box: '<path d="M8 2 13.5 5v6L8 14l-5.5-3V5ZM2.5 5 8 8l5.5-3M8 8v6"/>',
    laptop: '<rect x="3" y="3.5" width="10" height="7" rx="1"/><path d="M1.5 12.5h13"/>',
    branch: '<path d="M3.2 3.6a1.6 1.6 0 1 0 3.2 0a1.6 1.6 0 1 0-3.2 0M3.2 12.4a1.6 1.6 0 1 0 3.2 0a1.6 1.6 0 1 0-3.2 0M9.6 5.2a1.6 1.6 0 1 0 3.2 0a1.6 1.6 0 1 0-3.2 0M4.8 5.2v5.6M11.2 6.8c0 2.2-2.2 2.6-6.4 2.8"/>',
    dash: '<path d="M4.5 8h7"/>',
    "folder-link":
        '<path d="M7.5 12.5H2V4.2h4l1.2 1.5H14v2M9.6 10.1l1.2-1.2a1.6 1.6 0 0 1 2.3 2.3l-1.2 1.2M10.9 11.6l-1.2 1.2a1.6 1.6 0 0 1-2.3-2.3l1.2-1.2"/>',
    reset: '<path d="M2.75 4.25v3h3"/><path d="M3.1 7.25A5.25 5.25 0 1 1 4.6 11.7"/>',
    refresh:
        '<path d="M13.5 7a5.6 5.6 0 0 0-9.6-2.8L2.5 6M2.5 2.5V6H6M2.5 9a5.6 5.6 0 0 0 9.6 2.8l1.4-1.8M13.5 13.5V10H10"/>',
    tunler: '<path d="M2.5 13V8a5.5 5.5 0 0 1 11 0v5M5.5 13V8.3a2.5 2.5 0 0 1 5 0V13M1.5 13h13"/>',
    ngrok: '<path d="M5 12.5v-7M5 8.3A2.9 2.9 0 0 1 7.9 5.5h.2A2.9 2.9 0 0 1 11 8.4v4.1"/>',
    github: '<path d="M8 0c4.42 0 8 3.58 8 8a8.013 8.013 0 0 1-5.45 7.59c-.4.08-.55-.17-.55-.38 0-.27.01-1.13.01-2.2 0-.75-.25-1.23-.54-1.48 1.78-.2 3.65-.88 3.65-3.95 0-.88-.31-1.59-.82-2.15.08-.2.36-1.02-.08-2.12 0 0-.67-.22-2.2.82-.64-.18-1.32-.27-2-.27-.68 0-1.36.09-2 .27-1.53-1.03-2.2-.82-2.2-.82-.44 1.1-.16 1.92-.08 2.12-.51.56-.82 1.28-.82 2.15 0 3.06 1.86 3.75 3.64 3.95-.23.2-.44.55-.51 1.07-.46.21-1.61.55-2.33-.66-.15-.24-.6-.83-1.23-.82-.67.01-.27.38.01.53.34.19.73.9.82 1.13.16.45.68 1.31 2.69.94 0 .67.01 1.3.01 1.49 0 .21-.15.45-.55.38A7.995 7.995 0 0 1 0 8c0-4.42 3.58-8 8-8Z" fill="currentColor" stroke="none"/>',
    gitlab: '<path d="M3.2 3.6a1.6 1.6 0 1 0 3.2 0a1.6 1.6 0 1 0-3.2 0M3.2 12.4a1.6 1.6 0 1 0 3.2 0a1.6 1.6 0 1 0-3.2 0M9.6 5.2a1.6 1.6 0 1 0 3.2 0a1.6 1.6 0 1 0-3.2 0M4.8 5.2v5.6M11.2 6.8c0 2.2-2.2 2.6-6.4 2.8"/>',
    sentry: '<path d="M1.6 12.9h2.7a6.1 6.1 0 0 0-3-4.9M4 5.9a9.4 9.4 0 0 1 4.3 7h3.1M6.6 1.6A12.6 12.6 0 0 1 11.4 12.9M6.6 1.6a1.2 1.2 0 0 1 2.1 0l5.6 9.7a1.1 1.1 0 0 1-1 1.6h-1.9"/>',
    bulb: '<path d="M8 2.2a3.3 3.3 0 0 0-3.3 3.3c0 1.2.6 2 1.2 2.7.4.5.6 1 .6 1.6h3c0-.6.2-1.1.6-1.6.6-.7 1.2-1.5 1.2-2.7A3.3 3.3 0 0 0 8 2.2ZM6.5 12.2h3M7 14h2"/>',
    clock: '<path d="M2.6 8a5.4 5.4 0 1 0 1.6-3.8"/><path d="M2.4 2.6v2.6H5"/><path d="M8 5.2V8l1.9 1.3"/>',
    copy: '<rect x="5.5" y="5.5" width="8" height="8" rx="1.5"/><path d="M10.5 5.5v-2a1 1 0 0 0-1-1h-6a1 1 0 0 0-1 1v6a1 1 0 0 0 1 1h2"/>',
    attach: '<path d="M12.6 7.6 8 12.2a3 3 0 0 1-4.2-4.2l4.9-4.9a2 2 0 0 1 2.8 2.8L6.6 10.8a1 1 0 0 1-1.4-1.4L9.6 5"/>',
    send: '<path d="M8 13V3.5M4 7.2 8 3.2l4 4"/>',
    filter: '<path d="M2.5 4.5h11M4.5 8h7M6.5 11.5h3"/>',
    first: '<path d="M11.5 3.5 7 8l4.5 4.5M4.5 3.5v9"/>',
    last: '<path d="M4.5 3.5 9 8l-4.5 4.5M11.5 3.5v9"/>',
    records: '<path d="M2.5 2.5h4.5v4.5h-4.5zM9 2.5h4.5v4.5H9zM2.5 9h4.5v4.5h-4.5zM9 9h4.5v4.5H9z"/>',
    flask: '<path d="M6.2 2.5h3.6M6.8 2.5v3.6L3.4 12.1a1.2 1.2 0 0 0 1.1 1.8h7a1.2 1.2 0 0 0 1.1-1.8L9.2 6.1V2.5M5 10.5h6"/>',
    hammer: '<path d="M2.5 3h7.5v3.2H2.5zM10 4.2h3.5M6.2 6.2v7.3"/>',
    server: '<rect x="2.5" y="2.5" width="11" height="4.3" rx="1"/><rect x="2.5" y="9.2" width="11" height="4.3" rx="1"/><path d="M4.8 4.65h.1M4.8 11.35h.1"/>',
    eye: '<path d="M1.8 8s2.2-4 6.2-4 6.2 4 6.2 4-2.2 4-6.2 4-6.2-4-6.2-4Z"/><circle cx="8" cy="8" r="1.9"/>',
} as const;

export type IconName = keyof typeof SHAPES;

/** The forms an icon has of its own in a state; any other icon shows its state by its colour and fill. */
export const STATE_SHAPES: Partial<Record<IconName, Partial<Record<IconStatus, string>>>> = {
    todos: {
        open: '<circle cx="8" cy="8" r="5.75"/>',
        working:
            '<circle cx="8" cy="8" r="5.75"/><path d="M8 4.6A3.4 3.4 0 0 1 8 11.4Z" fill="currentColor" stroke="none"/>',
        testing:
            '<circle cx="8" cy="8" r="5.75"/><path d="M8 8V4.6A3.4 3.4 0 1 1 4.6 8Z" fill="currentColor" stroke="none"/>',
        checking:
            '<circle cx="8" cy="8" r="5.75"/><path d="M8 8V4.6A3.4 3.4 0 1 1 4.6 8Z" fill="currentColor" stroke="none"/>',
        waiting: '<circle cx="8" cy="8" r="5.75"/><path d="M5.7 8h4.6"/>',
        resting: '<circle cx="8" cy="8" r="5.75"/><path d="M5.7 8h4.6"/>',
        done: '<circle cx="8" cy="8" r="6.45" fill="currentColor" stroke="none"/><path d="M5.3 8.2l1.9 1.9 3.5-3.9" stroke="var(--icon-cut, var(--chip))" stroke-width="1.7"/>',
        cancelled: '<circle cx="8" cy="8" r="5.75"/><path d="M4 12 12 4"/>',
    },
    clock: {
        done: '<circle cx="8" cy="8" r="6.2" fill="currentColor" stroke="none"/><path d="M8 5V8l2 1.4" stroke="var(--icon-cut, var(--chip))" stroke-width="1.7"/>',
    },
    term: {
        done: '<rect x="1.4" y="2.4" width="13.2" height="11.2" rx="2" fill="currentColor" stroke="none"/><path d="M4.6 6.2 6.8 8.2 4.6 10.2M8.6 10.4h3" stroke="var(--icon-cut, var(--chip))" stroke-width="1.7"/>',
    },
};

/** The line through an icon whose record was cancelled, with a gap around it in the colour behind the icon. */
export const STRIKE =
    '<path d="M2.6 13.4 13.4 2.6" stroke="var(--icon-cut, var(--chip))" stroke-width="3.2"/><path d="M2.6 13.4 13.4 2.6"/>';
