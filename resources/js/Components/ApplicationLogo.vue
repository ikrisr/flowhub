<script setup>
defineProps({
    src: {
        type: String,
        default: '/images/logoimg.png',
    },
});
</script>

<template>
    <img :src="src" alt="FlowHub" class="object-contain" />
</template>
