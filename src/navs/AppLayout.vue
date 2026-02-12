<template>
  <div id="app-container">
     <div >
        <slot></slot>
      </div>
  </div>
</template>

<script>
import { mapGetters } from "vuex";

export default {
  components: {
  },
  data() {
    return {
    };
  },
  computed: {
    ...mapGetters([ "currentUser"]),
  },
  mounted() {
    setTimeout(() => {
      document.body.classList.add("default-transition");
    }, 100);
  },
};
</script>
<style scoped>
@media (min-width: 780px) {
main.mr120 {
  margin-right: 100px !important;
}
}
.main-hidden main.mr120 {
  margin-right: 20px !important;
}
</style>
