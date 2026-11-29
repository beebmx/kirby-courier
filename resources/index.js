import CourierView from './components/Areas/CourierView.vue'
import PreviewDialog from './components/Dialogs/PreviewDialog.vue'

window.panel.plugin('beebmx/courier', {
  components: {
    'k-courier-view': CourierView,
    'k-courier-preview-dialog': PreviewDialog,
  },
})
