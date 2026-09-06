<script>
import AccessRequestReview from './AccessRequestReview.vue'

// Keep the original review page, but also show the current cartable owner
// while the request is still in step 0 (مدیر بالادستی).
AccessRequestReview.computed.showCartableOwnerInHistory = function showCartableOwnerInHistory() {
  return !this.finalStatus && this.currentStep >= 0 && this.currentStep <= 2
}

export default AccessRequestReview
</script>
