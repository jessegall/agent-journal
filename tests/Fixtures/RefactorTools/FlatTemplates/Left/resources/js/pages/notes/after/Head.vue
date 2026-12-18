<script setup lang="ts">
import NoteActions from "./NoteActions.vue";

/**
 * The head of a note.
 */
defineProps<{ title: string }>();
</script>

<template>
    <main>
        <section>
            <header>
                <div>
                    <div>
                        <template v-if="$slots.actions">
                            <slot name="actions" />
                        </template>
                        <template v-else>
                            <NoteActions :title="title" />
                        </template>
                    </div>
                </div>
            </header>
        </section>
    </main>
</template>
