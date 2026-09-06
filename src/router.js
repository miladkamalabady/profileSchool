import Vue from "vue";
import VueRouter from "vue-router";
import AuthGuard from "./utils/auth.guard";
import { UserRole } from '@/utils/auth.roles'

Vue.use(VueRouter);

const routes = [
  {
    path: "/",
    redirect: { name: 'accessRequestList' },
  },
  {
    path: "/sso",
    meta: { title: 'سامانه درخواست دسترسی' },
    component: () => import(/* webpackChunkName: "sso" */ "./views/home/callbacksso"),
  },

  
  // ===== Access Request =====
  {
    path: "/access-request",
    name: "accessRequestList",
    component: () => import("./views/school/AccessRequestList"),
    meta: { title: 'لیست درخواست‌های دسترسی',loginRequired: true, },
  },
  {
    path: "/access-request/new",
    name: "accessRequestForm",
    component: () => import("./views/school/AccessRequestForm"),
    meta: { title: 'فرم درخواست دسترسی',loginRequired: true, },
  },
  {
    path: "/access-request/review/:id?",
    name: "accessRequestReview",
    component: () => import("./views/school/AccessRequestReviewWithSupervisor"),
    meta: { title: 'بررسی درخواست دسترسی',loginRequired: true, },
  },

  {
    name: "home",
    path: '/home',
    redirect: { name: 'accessRequestList',loginRequired: true, },
  },
  // ===== Admin =====
  {
    path: "/admin",
    component: () => import("./views/admin/AdminLayout"),
    meta: { loginRequired: true, roles: ['ADMIN'] },
    children: [
      {
        path: "",
        redirect: "reports",
      },
      {
        path: "reports",
        name: "adminReports",
        component: () => import("./views/admin/RequestReports"),
        meta: { title: 'گزارش درخواست‌ها', loginRequired: true, roles: ['ADMIN'] },
      },
      {
        path: "users",
        name: "adminUsers",
        component: () => import("./views/admin/UserManagement"),
        meta: { title: 'مدیریت کاربران', loginRequired: true, roles: ['ADMIN'] },
      },
      {
        path: "systems",
        name: "adminSystems",
        component: () => import("./views/admin/SystemManagement"),
        meta: { title: 'مدیریت سامانه‌ها', loginRequired: true, roles: ['ADMIN'] },
      },
      {
        path: "roles",
        name: "adminRoles",
        component: () => import("./views/admin/RoleManagement"),
        meta: { title: 'مدیریت نقش سامانه‌ها', loginRequired: true, roles: ['ADMIN'] },
      },
      {
        path: "notifications",
        name: "adminNotifications",
        component: () => import("./views/admin/NotificationSettings"),
        meta: { title: 'تنظیمات اطلاع‌رسانی', loginRequired: true, roles: ['ADMIN'] },
      },
    ],
  },

  {
    path: "/error",
    component: () => import(/* webpackChunkName: "home" */ "./views/Error"),
    meta: { title: 'خطا' },
  },
  {
    path: "/unauthorized",
    component: () => import(/* webpackChunkName: "home" */ "./views/Unauthorized"),
    meta: { title: 'خطای دسترسی' },
  },
  {
    path: "*",
    component: () => import(/* webpackChunkName: "home" */ "./views/Error")
  }
];

const router = new VueRouter({
  linkActiveClass: "active",
  routes,
  mode: "history",
});
router.beforeEach(AuthGuard);
router.afterEach((to) => {

  const defaultTitle = 'سامانه درخواست دسرتسی';
  document.title = (to.meta.title || defaultTitle) + ' | ' + defaultTitle;

  const description = to.meta.description || 'سامانه هوشمند درخواست دسترسی';

  let meta = document.querySelector("meta[name='description']");
  if (!meta) {
    meta = document.createElement('meta');
    meta.name = "description";
    document.head.appendChild(meta);
  }
  meta.setAttribute("content", description);

});


export default router;
