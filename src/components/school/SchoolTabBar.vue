<template>
  <b-navbar type="light" variant="light" class="school-tabbar justify-content-center">

    <b-navbar-nav>

      <b-nav-item
        :to="`/school/${schoolId}`"
        exact
        active-class="active-tab"
      >
        صفحه اصلی
      </b-nav-item>

      <b-nav-item
        :to="`/school/${schoolId}/news`"
        active-class="active-tab"
      >
        اخبار
      </b-nav-item>

      <b-nav-item
        :to="`/school/${schoolId}/teachers`"
        active-class="active-tab"
      >
        معلم‌ها
      </b-nav-item>

      <b-nav-item
        :to="`/school/${schoolId}/activities`"
        active-class="active-tab"
      >
        فعالیت‌ها
      </b-nav-item>

      <b-nav-item
        :to="`/school/${schoolId}/about`"
        active-class="active-tab"
      >
        درباره مدرسه
      </b-nav-item>

    </b-navbar-nav>

  </b-navbar>
</template>

<script>
export default {
  props:{
    schoolId:{
      type:[String,Number],
      required:true
    }
  }
}
</script>

<style scoped>
.school-tabbar{
  background:#f8f9fa;
  margin-bottom:20px;
  border-bottom:1px solid #ddd;
}

.school-tabbar .nav-link{
  font-weight:500;
  padding:12px 18px;
  color:#555;
}

.school-tabbar .nav-link:hover{
  color:#0d6efd;
}

.active-tab{
  font-weight:bold;
  border-bottom:2px solid #0d6efd;
  color:#0d6efd !important;
}
</style>
