<script setup lang="ts">
import { useInsertedTexts } from "../../composables/useInsertedTexts";
import InsertedName from "../display/InsertedName.vue";
import ComposerLine from "./ComposerLine.vue";

/**
 * The names of the secrets in the message being written, as the field itself can only show their tokens.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    text: string;
}>();

// ----------[ Composables ]----------

const { names } = useInsertedTexts(() => props.text);
</script>

<template>
    <template v-if="names.length > 0">
        <ComposerLine class="mx-1 mt-1 mb-2 flex-wrap gap-x-3" data-chat-inserted-names>
            <template v-for="(name, index) in names" :key="index">
                <InsertedName :name="name" />
            </template>
        </ComposerLine>
    </template>
</template>
