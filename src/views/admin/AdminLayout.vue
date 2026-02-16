<template>
  <div class="admin-layout">
    <b-navbar toggleable="lg" type="dark" variant="primary" class="admin-topbar">
      <b-navbar-brand to="/admin/dashboard">پنل ادمین</b-navbar-brand>

      <b-navbar-toggle target="admin-nav-collapse"></b-navbar-toggle>

      <b-collapse id="admin-nav-collapse" is-nav>
        <b-navbar-nav>
          <b-nav-item to="/home" exact-active-class="active">خانه</b-nav-item>
          <b-nav-item to="/admin/dashboard" exact-active-class="active">داشبورد</b-nav-item>
          <b-nav-item to="/admin/news" exact-active-class="active">اخبار</b-nav-item>
          <b-nav-item to="/admin/news/create" exact-active-class="active">ایجاد خبر</b-nav-item>
          <b-nav-item to="/admin/activities/create" exact-active-class="active">فعالیت‌ها</b-nav-item>
          <b-nav-item to="/admin/school-info" exact-active-class="active">ثبت اطلاعات مدرسه</b-nav-item>
        </b-navbar-nav>
      </b-collapse>
    </b-navbar>

    <b-container class="py-4">
      <router-view />
    </b-container>
  </div>
</template>


<style scoped>
.admin-topbar {
  box-shadow: 0 2px 10px rgba(0, 0, 0, 0.12);
}
.navbar-dark .navbar-nav .nav-link.active {
  font-weight: 700;
  border-bottom: 2px solid #fff;
}
</style>
