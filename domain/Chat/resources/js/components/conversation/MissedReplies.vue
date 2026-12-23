<script setup lang="ts">
import { computed, ref } from "vue";
import Icon from "@components/icon/Icon.vue";
import Popover from "@components/menu/Popover.vue";
import { messageTime } from "@shared/format";
import { translate } from "@shared/translate";
import type { PlacedReply } from "../../composables/useMissedReplies";

/**
 * The control above the message box that takes the reader to the replies they missed: the previous one, the next one, or
 * one out of the list behind the count. Without a missed reply below, its last button goes to the newest message.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    replies: readonly PlacedReply[];
    hasArrived: boolean;
    isAtNewest: boolean;
}>();

const emit = defineEmits<{
    show: [id: string];
    newest: [];
    readAll: [];
}>();

const LABEL = translate("chat.frontend.conversation.missed.label");
const PREVIOUS = translate("chat.frontend.conversation.missed.previous");
const NEXT = translate("chat.frontend.conversation.missed.next");
const NEW = translate("chat.frontend.conversation.missed.new");
const NEWEST = translate("chat.frontend.conversation.missed.newest");
const TO_NEWEST = translate("chat.frontend.conversation.missed.to_newest");
const READ_ALL = translate("chat.frontend.conversation.missed.read_all");

const SEGMENT =
    "inline-flex items-center justify-center gap-1.5 whitespace-nowrap px-[9px] tabular-nums outline-none transition-colors first:rounded-l-[6px] last:rounded-r-[6px] hover:bg-hover focus-visible:outline-2 focus-visible:-outline-offset-1 focus-visible:outline-focus motion-reduce:transition-none max-[760px]:min-w-11 max-[760px]:px-3";
const ROW =
    "flex h-8 w-full items-center gap-2.5 rounded-field px-2 text-left text-small outline-none hover:bg-sel focus-visible:bg-sel max-[760px]:h-11";

// ----------[ State ]----------

const isOpen = ref(false);

// ----------[ Computed ]----------

const above = computed(() => props.replies.filter(({ place }) => place === "above"));
const below = computed(() => props.replies.filter(({ place }) => place === "below"));
const isOnBothSides = computed(() => above.value.length > 0 && below.value.length > 0);
const count = computed(() => translate("chat.frontend.conversation.missed.count", { count: props.replies.length }));

// ----------[ Methods ]----------

function showPrevious(): void {
    const reply = above.value.at(-1);

    if (reply) emit("show", reply.id);
}

function showNext(): void {
    const reply = below.value[0];

    if (reply) emit("show", reply.id);
}

function choose(id: string): void {
    isOpen.value = false;
    emit("show", id);
}

function goToNewest(): void {
    isOpen.value = false;
    emit("newest");
}

function readAll(): void {
    isOpen.value = false;
    emit("readAll");
}
</script>

<template>
    <div
        role="group"
        :aria-label="LABEL"
        class="pointer-events-auto inline-flex h-7 items-stretch divide-x divide-border-2 rounded-field border border-border-3 bg-bg text-small text-text shadow-pop max-[760px]:h-10"
        data-missed-replies
    >
        <button
            type="button"
            :class="[SEGMENT, 'disabled:pointer-events-none disabled:opacity-40']"
            :aria-label="PREVIOUS"
            :title="PREVIOUS"
            :disabled="above.length === 0"
            data-previous-missed
            @click="showPrevious"
        >
            <Icon name="chevron-down" :size="13" class="rotate-180" />
            <template v-if="isOnBothSides">
                <span>{{ above.length }}</span>
            </template>
        </button>
        <Popover v-model:open="isOpen" :label="LABEL" side="above" :width="420" sheet-on-phone>
            <template #trigger="{ open, toggle, panelId }">
                <button
                    type="button"
                    :class="[SEGMENT, 'font-medium', { 'bg-sel': open }]"
                    aria-haspopup="dialog"
                    :aria-expanded="open"
                    :aria-controls="panelId"
                    data-missed-count
                    @click="toggle"
                >
                    {{ count }}
                </button>
            </template>
            <div class="p-1.5" data-missed-list>
                <div class="flex h-7 items-center gap-2 pr-1 pl-2 text-small text-text-3">
                    <span class="flex-1">{{ count }}</span>
                    <button
                        type="button"
                        class="h-6 rounded-field px-2 text-text-2 outline-none hover:bg-sel hover:text-text focus-visible:bg-sel max-[760px]:h-9"
                        data-read-all
                        @click="readAll"
                    >
                        {{ READ_ALL }}
                    </button>
                </div>
                <button
                    v-for="reply in replies"
                    :key="reply.id"
                    type="button"
                    :class="ROW"
                    :data-missed-reply="reply.id"
                    @click="choose(reply.id)"
                >
                    <time class="min-w-[34px] flex-none text-badge text-text-3 tabular-nums">
                        {{ messageTime(reply.at, new Date()) }}
                    </time>
                    <span class="min-w-0 flex-1 truncate">{{ reply.text }}</span>
                    <Icon
                        name="chevron-down"
                        :size="12"
                        class="text-text-3"
                        :class="{ 'rotate-180': reply.place === 'above' }"
                    />
                </button>
                <template v-if="!isAtNewest">
                    <div class="-mx-1.5 my-1.5 h-px bg-line" role="separator" />
                    <button type="button" :class="[ROW, 'text-text-2']" @click="goToNewest">
                        <span class="flex w-[34px] flex-none"><Icon name="chevron-down" :size="13" /></span>
                        {{ TO_NEWEST }}
                    </button>
                </template>
            </div>
        </Popover>
        <template v-if="below.length > 0">
            <button
                type="button"
                :class="[SEGMENT, { 'bg-brand text-on-brand hover:bg-brand': hasArrived }]"
                :aria-label="NEXT"
                :title="NEXT"
                data-next-missed
                @click="showNext"
            >
                <Icon name="chevron-down" :size="13" />
                <template v-if="hasArrived || isOnBothSides">
                    <span>{{ hasArrived ? NEW : below.length }}</span>
                </template>
            </button>
        </template>
        <template v-else-if="!isAtNewest">
            <button type="button" :class="SEGMENT" data-to-newest @click="goToNewest">
                <Icon name="chevron-down" :size="13" />
                {{ NEWEST }}
            </button>
        </template>
    </div>
</template>
