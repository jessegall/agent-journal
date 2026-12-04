<script setup lang="ts">
import { computed, ref, useTemplateRef } from "vue";
import ChipButton from "@components/button/ChipButton.vue";
import Popover from "@components/menu/Popover.vue";
import MessageAction from "./MessageAction.vue";

/**
 * React among a message's hover controls: it opens the choice of an emoji to react with. It is the one way to add a
 * reaction; under a message only the reactions that were given show.
 */
defineProps<{ speaker: string }>();

const emit = defineEmits<{ choose: [emoji: string] }>();

const EMOJIS = ["👍", "❤️", "🎉", "👀", "✅", "🙏"];

const isChoosing = ref(false);
const word = useTemplateRef<InstanceType<typeof MessageAction>>("word");
// The button the choice opens under.
const opener = computed(() => (word.value?.$el as HTMLElement | undefined) ?? null);

function choose(emoji: string): void {
    isChoosing.value = false;
    emit("choose", emoji);
}

defineExpose({ open: () => (isChoosing.value = true) });
</script>

<template>
    <MessageAction
        ref="word"
        icon="smile"
        :aria-label="`React to ${speaker}'s message`"
        aria-haspopup="dialog"
        @click="isChoosing = !isChoosing"
    >
        React
    </MessageAction>
    <Popover v-model:open="isChoosing" label="Choose a reaction" :anchor="opener">
        <div class="flex gap-1 p-1.5">
            <template v-for="emoji in EMOJIS" :key="emoji">
                <ChipButton size="md" @click="choose(emoji)">{{ emoji }}</ChipButton>
            </template>
        </div>
    </Popover>
</template>
