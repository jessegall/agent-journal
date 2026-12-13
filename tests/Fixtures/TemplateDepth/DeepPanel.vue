<script setup lang="ts">
defineProps<{ groups: { name: string; items: string[] }[]; isOpen: boolean }>();
</script>

<template>
    <section>
        <!-- <div><div><div><div><div><div><div>A comment never counts.</div></div></div></div></div></div></div> -->
        <div>
            <template v-if="isOpen">
                <ul>
                    <template v-for="group in groups" :key="group.name">
                        <li>
                            {{ group.items.length > 1 ? "<b>" : "one" }}
                            <!-- The seventh level starts below. -->
                            <span>{{ group.name }}</span>
                            <p><b>deeper</b></p>
                        </li>
                    </template>
                </ul>
                <ol>
                    <li>
                        <p>
                            <em>second</em>
                        </p>
                    </li>
                </ol>
            </template>
        </div>
    </section>
</template>
