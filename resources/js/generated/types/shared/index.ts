export type ButtonNode = {type: 'button'; key: string; label: string; emphasis: 'primary' | 'secondary' | 'quiet'; target: DockLink | null};
export type CardWidth = 'fitted' | 'full';
export type ConsoleOutputNode = {type: 'console-output'; key: string; stream: 'stdout' | 'stderr' | 'combined'; blocks: {stream: 'stdout' | 'stderr' | 'merged'; lines: string[]; isLastLineOpen: boolean}[]; earlier: {runId: string; segmentId: string; streams: ('stdout' | 'stderr' | 'merged')[]; before: number} | null; later: {runId: string; segmentId: string; starts: {stream: 'stdout' | 'stderr' | 'merged'; byte: number}[]} | null; open: DockLink | null};
export type CountedProgressNode = {type: 'counted-progress'; key: string; completed: number; total: number};
export type CursorPaginatedDataCollection<TKey, TValue> = CursorPaginator<TKey, TValue>;
export type CursorPaginator<TKey, TValue> = {
data: TKey extends string ? Record<TKey, TValue> : TValue[],
links: {
url: string | null,
label: string,
active: boolean,
}[],
meta: {
path: string,
per_page: number,
next_cursor: string | null,
next_page_url: string | null,
prev_cursor: string | null,
prev_page_url: string | null,
},
};
export type CursorPaginatorInterface<TKey, TValue> = CursorPaginator<TKey, TValue>;
export type DisclosureNode = {type: 'disclosure'; key: string; title: string; initial: 'open' | 'closed'; children: DockNode[]};
export type DockCardEnvelope = {version: 1; entryId: string; source: {type: string; id: string}; accessibleName: string; header: DockHeader; open: DockLink | null; root: DockNode | null};
export type DockHeader = {title: string; value: string; icon: DockIcon; state: StateLabelNode | null; details: DockNode[]; width: CardWidth};
export type DockIcon = 'home' | 'speech' | 'plan' | 'todos' | 'rules' | 'docs' | 'activity' | 'accounts' | 'connections' | 'sequence' | 'clock' | 'settings' | 'agents' | 'profiles' | 'skill' | 'folder' | 'github' | 'laptop' | 'file' | 'term' | 'refresh' | 'start' | 'arrow' | 'back' | 'plus' | 'tick' | 'memory' | 'chip' | 'bolt' | 'minimize' | 'records';
export type DockLink = {page: string; href: string};
export type DockNode = StackNode | RowNode | GroupNode | DisclosureNode | SubtitleNode | StateLabelNode | CountedProgressNode | IndeterminateProgressNode | DurationNode | ConsoleOutputNode | MessagesExcerptNode | ButtonNode | RichTextNode;
export type DurationNode = {type: 'duration'; key: string; startedAt: string; finishedAt: string | null};
export type GroupNode = {type: 'group'; key: string; label: string; children: DockNode[]};
export type IndeterminateProgressNode = {type: 'indeterminate-progress'; key: string; label: string};
export type LengthAwarePaginator<TKey, TValue> = {
data: TKey extends string ? Record<TKey, TValue> : TValue[],
links: {
url: string | null,
label: string,
active: boolean,
}[],
meta: {
total: number,
current_page: number,
first_page_url: string,
from: number | null,
last_page: number,
last_page_url: string,
next_page_url: string | null,
path: string,
per_page: number,
prev_page_url: string | null,
to: number | null,
},
};
export type LengthAwarePaginatorInterface<TKey, TValue> = LengthAwarePaginator<TKey, TValue>;
export type MessagesExcerptNode = {type: 'messages-excerpt'; key: string; messages: {speaker: string; sentAt: string; preview: string}[]; open: DockLink | null};
export type PaginatedDataCollection<TKey, TValue> = LengthAwarePaginator<TKey, TValue>;
export type RichTextNode = {type: 'rich-text'; key: string; html: string};
export type RowNode = {type: 'row'; key: string; alignment: 'start' | 'center' | 'end' | 'between'; children: DockNode[]};
export type StackNode = {type: 'stack'; key: string; children: DockNode[]};
export type StateLabelNode = {type: 'state-label'; key: string; text: string; tone: 'neutral' | 'good' | 'warn' | 'danger' | 'note' | 'muted'; mark: 'busy' | 'done' | 'failed' | null};
export type SubtitleNode = {type: 'subtitle'; key: string; text: string};
