<script setup lang="ts">
/**
 * A service's own mark, bare at 20 px in a list and 36 px in a reader, in its own colours; GitHub follows the text
 * colour and Sentry lightens in the dark scheme (Home v6 step 36). A service with no mark shows its first two letters
 * on a chip tile.
 */
const props = withDefaults(defineProps<{ provider: string; label: string; size?: 20 | 36 }>(), { size: 20 });

const marks: Record<string, string> = {
    github: `<svg viewBox="0 0 16 16"><path fill="currentColor" d="M8 0C3.58 0 0 3.58 0 8c0 3.54 2.29 6.53 5.47 7.59.4.07.55-.17.55-.38 0-.19-.01-.82-.01-1.49-2.01.37-2.53-.49-2.69-.94-.09-.23-.48-.94-.82-1.13-.28-.15-.68-.52-.01-.53.63-.01 1.08.58 1.23.82.72 1.21 1.87.87 2.33.66.07-.52.28-.87.51-1.07-1.78-.2-3.64-.89-3.64-3.95 0-.87.31-1.59.82-2.15-.08-.2-.36-1.02.08-2.12 0 0 .67-.21 2.2.82.64-.18 1.32-.27 2-.27.68 0 1.36.09 2 .27 1.53-1.04 2.2-.82 2.2-.82.44 1.1.16 1.92.08 2.12.51.56.82 1.27.82 2.15 0 3.07-1.87 3.75-3.65 3.95.29.25.54.73.54 1.48 0 1.07-.01 1.93-.01 2.2 0 .21.15.46.55.38A8.01 8.01 0 0 0 16 8c0-4.42-3.58-8-8-8z"/></svg>`,
    gitlab: `<svg viewBox="0 0 24 24"><path fill="#E24329" d="M12 21.4 15.7 10H8.3z"/><path fill="#FC6D26" d="M12 21.4 8.3 10H3.1z"/><path fill="#FCA326" d="M3.1 10 2 13.4a.8.8 0 0 0 .3.9L12 21.4z"/><path fill="#E24329" d="M3.1 10h5.2L6.1 3.2a.4.4 0 0 0-.7 0z"/><path fill="#FC6D26" d="M12 21.4 15.7 10h5.2z"/><path fill="#FCA326" d="M20.9 10 22 13.4a.8.8 0 0 1-.3.9L12 21.4z"/><path fill="#E24329" d="M20.9 10h-5.2l2.2-6.8a.4.4 0 0 1 .7 0z"/></svg>`,
    linear: `<svg viewBox="0 0 24 24"><path fill="#5E6AD2" d="M2.9 14.3 9.7 21.1A9.6 9.6 0 0 1 2.9 14.3zM2.5 11.6l9.9 9.9a9.6 9.6 0 0 0 2.1-.3L2.8 9.5a9.6 9.6 0 0 0-.3 2.1zM3.5 7.6l12.9 12.9a9.7 9.7 0 0 0 1.6-1L4.5 6a9.7 9.7 0 0 0-1 1.6zM5.8 4.9A9.6 9.6 0 1 1 19.1 18.2z"/></svg>`,
    jira: `<svg viewBox="0 0 24 24"><path fill="#2684FF" d="M21.6 11.3 12.7 2.4 12 1.7 5.3 8.4l-3 3a.9.9 0 0 0 0 1.3l6.1 6.1L12 22.3l6.7-6.7.1-.1 2.8-2.9a.9.9 0 0 0 0-1.3zM12 14.9 9.1 12 12 9.1l2.9 2.9z"/><path fill="#0052CC" d="M12 9.1a4.9 4.9 0 0 1 0-6.9L5.3 8.9l3.7 3.7z" opacity=".85"/><path fill="#0052CC" d="M14.9 12 12 14.9a4.9 4.9 0 0 1 0 6.9l6.7-6.7z" opacity=".85"/></svg>`,
    sentry: `<svg viewBox="0 0 24 24"><path fill="var(--service-mark-sentry)" d="M13.6 3.2a1.9 1.9 0 0 0-3.2 0L7.7 7.9a13.1 13.1 0 0 1 7.2 10.8h-1.9A11.2 11.2 0 0 0 6.8 9.5l-2.5 4.3a7.6 7.6 0 0 1 4.4 4.9H4.4a.3.3 0 0 1-.3-.5l1.2-2.1a4.4 4.4 0 0 0-1.4-.8l-1.2 2.1a2 2 0 0 0 .7 2.6 2 2 0 0 0 1 .3h6a9.4 9.4 0 0 0-3.9-7.3l1-1.6a11.3 11.3 0 0 1 4.8 8.9h5.1A16.6 16.6 0 0 0 9.8 6.3l1.9-3.3a.3.3 0 0 1 .6 0l8.4 14.6a.3.3 0 0 1-.3.5h-2a15 15 0 0 1 0 1.9h2a2 2 0 0 0 2-2 2 2 0 0 0-.3-1z"/></svg>`,
    slack: `<svg viewBox="0 0 24 24"><rect x="8.6" y="13" width="3" height="8.5" rx="1.5" fill="#E01E5A"/><rect x="2.5" y="13" width="5" height="3" rx="1.5" fill="#E01E5A"/><rect x="2.5" y="8.6" width="8.5" height="3" rx="1.5" fill="#36C5F0"/><rect x="8.6" y="2.5" width="3" height="5" rx="1.5" fill="#36C5F0"/><rect x="12.4" y="2.5" width="3" height="8.5" rx="1.5" fill="#2EB67D"/><rect x="16.5" y="8.6" width="5" height="3" rx="1.5" fill="#2EB67D"/><rect x="13" y="12.4" width="8.5" height="3" rx="1.5" fill="#ECB22E"/><rect x="12.4" y="16.5" width="3" height="5" rx="1.5" fill="#ECB22E"/></svg>`,
};
</script>

<template>
    <template v-if="marks[provider]">
        <!-- eslint-disable-next-line vue/no-v-html -- the marks are the fixed SVGs above, never input -->
        <span
            class="service-mark inline-flex shrink-0 text-text"
            :style="{ width: `${props.size}px`, height: `${props.size}px` }"
            aria-hidden="true"
            v-html="marks[provider]"
        />
    </template>
    <template v-else>
        <span
            class="inline-flex shrink-0 items-center justify-center border border-line bg-chip font-semibold text-text"
            :class="props.size === 36 ? 'size-10 rounded-[10px] text-[14px]' : 'size-6 rounded-[6px] text-[10.5px]'"
            aria-hidden="true"
            >{{ label.slice(0, 2) }}</span
        >
    </template>
</template>

<style scoped>
.service-mark {
    --service-mark-sentry: #362d59;
}

@media (prefers-color-scheme: dark) {
    .service-mark {
        --service-mark-sentry: #c4b8ff;
    }
}

.service-mark :deep(svg) {
    display: block;
    width: 100%;
    height: 100%;
    shape-rendering: geometricPrecision;
}
</style>
