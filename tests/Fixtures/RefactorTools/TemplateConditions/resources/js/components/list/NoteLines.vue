<script setup lang="ts">
defineProps<{ notes: string[]; notice?: string }>();
</script>

<template>
    <div>
        <p v-if="notes.length === 0" class="text-text-3">None</p>
        <ul v-else>
            <li v-for="note in notes" :key="note" class="truncate">
                <strong v-if="note === notice">{{ note }}</strong>
            </li>
        </ul>
        <Transition>
            <p v-if="notice">{{ notice }}</p>
        </Transition>
    </div>
</template>
