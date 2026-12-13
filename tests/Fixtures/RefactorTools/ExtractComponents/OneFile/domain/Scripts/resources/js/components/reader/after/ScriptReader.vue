<script setup lang="ts">
import Button from "@components/button/Button.vue";
import ScriptNotice from "../feedback/ScriptNotice.vue";

/**
 * A script with what happened to it above its source.
 */
defineProps<{ source: string; offered: string | null; takenLines: string }>();
defineEmits<{ take: [text: string]; undo: [] }>();
</script>

<template>
    <section class="flex min-h-0 flex-col">
        <template v-if="offered !== null">
            <ScriptNotice text="This script was changed while you were typing." data-script-offered>
                <Button variant="bordered" size="small" data-script-take-over @click="$emit('take', offered)">
                    Take that version
                </Button>
            </ScriptNotice>
        </template>
        <ScriptNotice :text="takenLines" data-script-taken>
            <Button variant="bordered" size="small" data-script-undo @click="$emit('undo')">Undo</Button>
        </ScriptNotice>
        <pre>{{ source }}</pre>
    </section>
</template>
