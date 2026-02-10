<script setup lang="ts">
import type { HTMLAttributes } from 'vue'
import { cn } from '@/lib/utils'

const props = defineProps<{
  class?: HTMLAttributes['class']
}>()
</script>

<template>
  <th
    :class="cn('h-12 px-4 text-left align-middle font-bold text-white bg-violet-500 uppercase tracking-wider text-xs first:rounded-tl-lg last:rounded-tr-lg [&:has([role=checkbox])]:pr-0', props.class)"
  >
    <slot />
  </th>
</template>
