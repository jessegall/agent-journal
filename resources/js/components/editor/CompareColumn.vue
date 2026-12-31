<script setup lang="ts">
import SecondaryButton from "@components/button/SecondaryButton.vue";
import ActorAvatar from "@components/icon/ActorAvatar.vue";
import TextChanges from "./TextChanges.vue";

/**
 * One of two versions: whose it is, the button that keeps it, and its text with what differs from the other.
 */

// ----------[ Setup ]----------

defineProps<{
    name: string;
    owner: string;
    keepLabel: string;
    before: string;
    after: string;
}>();

const emit = defineEmits<{
    keep: [];
}>();
</script>

<template>
    <section class="flex min-h-0 flex-1 flex-col">
        <header class="flex h-11 flex-none items-center gap-2 border-b border-line pr-3 pl-6 text-field text-text">
            <ActorAvatar :name="name" />
            <span class="min-w-0 flex-1 truncate">{{ owner }}</span>
            <SecondaryButton size="small" @click="emit('keep')">{{ keepLabel }}</SecondaryButton>
        </header>
        <div class="min-h-0 flex-1 overflow-y-auto px-6 py-8 max-[760px]:px-5 max-[760px]:py-5" scroll-region>
            <TextChanges :before="before" :after="after" />
        </div>
    </section>
</template>
