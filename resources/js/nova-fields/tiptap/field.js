import FormField from './FormField.vue'
import DetailField from './DetailField.vue'
import IndexField from './IndexField.vue'

Nova.booting((app) => {
  app.component('form-tiptap-field', FormField)
  app.component('detail-tiptap-field', DetailField)
  app.component('index-tiptap-field', IndexField)
})
