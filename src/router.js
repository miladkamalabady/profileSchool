import Vue from "vue";
import VueRouter from "vue-router";
import AuthGuard from "./utils/auth.guard";
import { UserRole, RequestStatus } from '@/utils/auth.roles'

Vue.use(VueRouter);

const routes = [
  {
    path: "/",
    component: () => import("./views/home"),
    redirect: `home`,
  },
  {
    path: "/sso",
    component: () => import(/* webpackChunkName: "sso" */ "./views/home/callbacksso"),
  },
  
  // ===== School Public Portal =====
{
  path: "/school/:schoolId",
  component: () => import("./views/school/SchoolLayout"),
  children: [

    {
      path: "",
      name: "schoolHome",
      component: () => import("./views/school/SchoolHome"),
    },

    {
      path: "news",
      name: "schoolNews",
      component: () => import("./views/school/SchoolNews"),
    },

    {
      path: "news/:id",
      name: "schoolNewsDetail",
      component: () => import("./views/school/SchoolNewsDetail"),
    },

    {
      path: "teachers",
      name: "schoolTeachers",
      component: () => import("./views/school/SchoolTeachers"),
    },

    {
      path: "activities",
      name: "schoolActivities",
      component: () => import("./views/school/SchoolActivities"),
    },

    {
      path: "about",
      name: "schoolAbout",
      component: () => import("./views/school/SchoolAbout"),
    }
  ]
},// ===== Admin Panel =====
{
  path: "/admin",
  component: () => import("./views/admin/AdminLayout"),
  meta: { loginRequired: true },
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
      meta: { role: UserRole.Principal }
    },
    {
      path: "news/create",
      name: "adminNewsCreate",
      component: () => import("./views/admin/AdminCreateActivity"),
      meta: { role: UserRole.Principal }
    },
    {
      path: "activities/create",
      name: "adminActivities",
      component: () => import("./views/admin/AdminActivities"),
      meta: { role: UserRole.Principal }
    }

  ]
},
  {
    name: "home",
    path: '/home',
    component: () => import(/* webpackChunkName: "home" */ "./views/school/SchoolHome"),
    meta: { loginRequired: false },
  },
  {
    path: "/error",
    component: () => import(/* webpackChunkName: "home" */ "./views/Error")
  },
  {
    path: "/unauthorized",
    component: () => import(/* webpackChunkName: "home" */ "./views/Unauthorized")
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
export default router;
