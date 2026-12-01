<template>
  <span class="text-sm text-gray-500 dark:text-gray-400">{{ excerpt }}</span>
</template>

<script>
export default {
  props: ['field', 'resourceName', 'resourceId'],

  computed: {
    excerpt() {
      const val = this.field?.value
      if (!val) return '—'
      try {
        const doc = typeof val === 'string' ? JSON.parse(val) : val
        const text = this.extractText(doc).trim()
        return text.length > 80 ? text.slice(0, 80) + '…' : text || '—'
      } catch {
        return '—'
      }
    },
  },

  methods: {
    extractText(node) {
      if (!node) return ''
      if (node.type === 'text') return node.text || ''
      if (!node.content) return ''
      return node.content.map(n => this.extractText(n)).join(' ')
    },
  },
}
</script>
