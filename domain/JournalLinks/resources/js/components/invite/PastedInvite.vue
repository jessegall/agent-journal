<script setup lang="ts">
import { computed } from "vue";
import Icon from "@components/icon/Icon.vue";
import InitialsAvatar from "@components/icon/InitialsAvatar.vue";
import type { InvitePreviewData } from "@generated/types/journallinks";
import { translate } from "@shared/translate";
import { useNow } from "@shared/useNow";
import { untilTime } from "../../composables/inviteTime";

/**
 * Whose journal a pasted link is of and which chat it opens; two plain words while no link is read.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    invite: InvitePreviewData | null;
}>();

// ----------[ Composables ]----------

const now = useNow();

// ----------[ Computed ]----------

const owner = computed(() => props.invite?.journal ?? translate("journal-links.frontend.join.journal"));

const chat = computed(() =>
    props.invite
        ? `${props.invite.label} · ${untilTime(props.invite.until, now.value)}`
        : translate("journal-links.frontend.join.chat"),
);

const initial = computed(() => lastWordOf(owner.value).charAt(0).toUpperCase());

// ----------[ Methods ]----------

function lastWordOf(name: string): string {
    return name.trim().split(/\s+/).at(-1) ?? "";
}
</script>

<template>
    <div class="flex min-w-0 items-center gap-3" data-pasted-invite>
        <template v-if="invite">
            <InitialsAvatar :initials="initial" class="size-9 bg-chip text-small font-semibold text-text" />
        </template>
        <template v-else>
            <span class="grid size-9 flex-none place-items-center rounded-full bg-chip text-text-2">
                <Icon name="journal" :size="16" />
            </span>
        </template>
        <div class="flex min-w-0 flex-col">
            <span class="truncate text-field" :class="invite ? 'font-medium text-text' : 'text-text-2'">
                {{ owner }}
            </span>
            <span class="truncate text-small text-text-3">{{ chat }}</span>
        </div>
    </div>
</template>
