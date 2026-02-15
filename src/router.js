import Vue from "vue";
import VueRouter from "vue-router";
import AuthGuard from "./utils/auth.guard";
import { UserRole } from '@/utils/auth.roles'

Vue.use(VueRouter);

const routes = [
  {
    path: "/",
    component: () => import("./views/home"),
    meta: { title: 'سامانه مدارس' },
    redirect: `home`,
  },
  {
    path: "/sso",
    meta: { title: 'سامانه مدارس' },
    component: () => import(/* webpackChunkName: "sso" */ "./views/home/callbacksso"),
  },

  // ===== School Public Portal =====
  {
    path: "/school/:schoolId",
    meta: { title: 'صفحه مدرسه' },
    component: () => import("./views/school/SchoolLayout"),
    children: [

      {
        path: "",
        name: "schoolHome",
        component: () => import("./views/school/SchoolHome"),
        meta: { title: 'معرفی مدرسه' },
      },

      {
        path: "news",
        name: "schoolNews",
        component: () => import("./views/school/SchoolNews"),
        meta: { title: 'مشاهده اخبار' }
      },

      {
        path: "news/:id",
        name: "schoolNewsDetail",
        component: () => import("./views/school/SchoolNewsDetail"),
        meta: { title: 'مشاهده خبر' }
      },

      {
        path: "teachers",
        name: "schoolTeachers",
        component: () => import("./views/school/SchoolTeachers"),
        meta: { title: 'معلمان مدرسه' }
      },

      {
        path: "activities",
        name: "schoolActivities",
        component: () => import("./views/school/SchoolActivities"),
        meta: { title: 'فعالیت مدرسه' }
      },

      {
        path: "about",
        name: "schoolAbout",
        component: () => import("./views/school/SchoolAbout"),
        meta: { title: 'درباره مدرسه' }
      }
    ]
  },// ===== Admin Panel =====
  {
    path: "/admin",
    component: () => import("./views/admin/AdminLayout"),
    meta: { title: 'پنل ادمین' },
    // meta: { loginRequired: true },
    children: [

      {
        path: "",
        name: "adminDashboard",
        component: () => import("./views/admin/AdminDashboard"),
      },

      {
        path: "news",
        name: "adminNews",
        component: () => import("./views/admin/AdminNews"),
        meta: { title: 'پنل ادمین اخبار' },
        meta: { role: UserRole.Principal }
      },
      {
        path: "news/create",
        name: "adminNewsCreate",
        component: () => import("./views/admin/AdminCreateActivity"),
        meta: { title: 'ایجاد خبر' },
        meta: { role: UserRole.Principal }
      },
      {
        path: "activities/create",
        name: "adminActivities",
        meta: { title: 'ایجاد فعالیت' },
        component: () => import("./views/admin/AdminActivities"),
        meta: { role: UserRole.Principal }
      }

    ]
  },
  {
    name: "home",
    path: '/home',
    component: () => import(/* webpackChunkName: "home" */ "./views/school/SchoolHome"),
    meta: { title: 'خانه' },
    meta: { loginRequired: false },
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
  meta: {
    title: 'معرفی مدرسه',
    description: 'آشنایی با امکانات، کادر آموزشی و برنامه‌های مدرسه'
  },
  linkActiveClass: "active",
  routes,
  mode: "history",
});
router.beforeEach(AuthGuard);
router.afterEach((to) => {

  const defaultTitle = 'سامانه مدارس';
  document.title = (to.meta.title || defaultTitle) + ' | ' + defaultTitle;

  const description = to.meta.description || 'سامانه هوشمند مدیریت مدارس';

  let meta = document.querySelector("meta[name='description']");
  if (!meta) {
    meta = document.createElement('meta');
    meta.name = "description";
    document.head.appendChild(meta);
  }
  meta.setAttribute("content", description);

});


export default router;
