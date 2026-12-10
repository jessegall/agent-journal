<script setup lang="ts">
import { ref } from "vue";

const items = ref<string[]>([]);
const page = ref(1);

function take(reply: { data: string[] }): void {
    items.value.push(...reply.data);
    items.value = [...items.value, ...reply.data];
    page.value = page.value + 1;
    const address = `/rows?page=${page.value}`;
}
</script>
