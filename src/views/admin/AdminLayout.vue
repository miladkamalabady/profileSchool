<template>
  <div class="ad-shell" dir="rtl">

    <!-- ===== Sidebar ===== -->
    <aside :class="['ad-sidebar', { mini: mini }]">
      <div class="ad-logo">
        <div class="ad-logo-icon">ح</div>
        <span v-if="!mini" class="ad-logo-text">پنل مدیریت</span>
      </div>

      <nav class="ad-nav">
        <router-link :to="{ name: 'adminReports' }" class="ad-nav-item" active-class="ad-active">
          <span class="ad-icon">📊</span>
          <span v-if="!mini" class="ad-label">گزارش درخواست‌ها</span>
        </router-link>
        <router-link :to="{ name: 'adminUsers' }" class="ad-nav-item" active-class="ad-active">
          <span class="ad-icon">👥</span>
          <span v-if="!mini" class="ad-label">مدیریت کاربران</span>
        </router-link>
        <router-link v-if="isSuperAdmin" :to="{ name: 'adminSystems' }" class="ad-nav-item" active-class="ad-active">
          <span class="ad-icon">🖥</span>
          <span v-if="!mini" class="ad-label">مدیریت سامانه‌ها</span>
        </router-link>
        <router-link :to="{ name: 'adminRoles' }" class="ad-nav-item" active-class="ad-active">
          <span class="ad-icon">🔑</span>
          <span v-if="!mini" class="ad-label">نقش سامانه‌ها</span>
        </router-link>
        <router-link v-if="isSuperAdmin" :to="{ name: 'adminNotifications' }" class="ad-nav-item" active-class="ad-active">
          <span class="ad-icon">🔔</span>
          <span v-if="!mini" class="ad-label">اطلاع‌رسانی بله</span>
        </router-link>
      </nav>

      <div class="ad-sidebar-footer">
        <button class="ad-toggle-btn" @click="mini = !mini" :title="mini ? 'بازکردن منو' : 'جمع کردن منو'">
          {{ mini ? '◄' : '►' }}
        </button>
      </div>
    </aside>

    <!-- ===== Main ===== -->
    <div class="ad-main">
      <header class="ad-topbar">
        <span class="ad-page-title">{{ $route.meta.title || 'پنل مدیریت' }}</span>
        <div class="ad-topbar-right">
          <span v-if="currentUser" class="ad-user-name">{{ currentUser.fullName }}</span>
          <span v-if="currentUser && currentUser.isAdmin"         class="ad-role-badge ad-role-super">سوپر ادمین</span>
          <span v-else-if="currentUser && currentUser.isAnyAdmin" class="ad-role-badge ad-role-admin">ادمین</span>
          <button class="ad-back-btn" @click="$router.push('/access-request')">
            ← بازگشت به سامانه
          </button>
        </div>
      </header>

      <main class="ad-content">
        <router-view />
      </main>
    </div>

  </div>
</template>

<script>
import { mapGetters } from 'vuex'
export default {
  name: 'AdminLayout',
  data() { return { mini: false } },
  computed: {
    ...mapGetters(['currentUser']),
    isSuperAdmin() { return !!(this.currentUser?.isAdmin) },
  },
}
</script>

<style scoped>
* { box-sizing: border-box; margin: 0; padding: 0; }

.ad-shell {
  display: flex;
  flex-direction: row;
  min-height: 100vh;
  background: #f0f2f5;
}

/* ── Sidebar ── */
.ad-sidebar {
  width: 220px;
  min-height: 100vh;
  background: #1a2236;
  display: flex;
  flex-direction: column;
  transition: width .25s;
  flex-shrink: 0;
}
.ad-sidebar.mini { width: 64px; }

.ad-logo {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 20px 16px;
  border-bottom: 1px solid #283148;
}
.ad-logo-icon {
  width: 36px; height: 36px;
  background: #4a90d9;
  border-radius: 8px;
  display: flex; align-items: center; justify-content: center;
  font-size: 18px; font-weight: 700; color: #fff;
  flex-shrink: 0;
}
.ad-logo-text { color: #e2e8f0; font-size: 15px; font-weight: 600; white-space: nowrap; }

.ad-nav { flex: 1; padding: 12px 8px; display: flex; flex-direction: column; gap: 4px; }
.ad-nav-item {
  display: flex; align-items: center; gap: 12px;
  padding: 10px 12px;
  border-radius: 8px;
  color: #8fa0b8;
  text-decoration: none;
  font-size: 14px;
  transition: background .2s, color .2s;
  white-space: nowrap;
}
.ad-nav-item:hover { background: #283148; color: #e2e8f0; }
.ad-nav-item.ad-active { background: #4a90d9; color: #fff; }
.ad-icon { font-size: 18px; flex-shrink: 0; }

.ad-sidebar-footer { padding: 12px 8px; }
.ad-toggle-btn {
  width: 100%; padding: 8px;
  background: #283148; border: none;
  border-radius: 8px; color: #8fa0b8;
  cursor: pointer; font-size: 14px;
  transition: background .2s;
}
.ad-toggle-btn:hover { background: #344060; color: #e2e8f0; }

/* ── Main ── */
.ad-main { flex: 1; display: flex; flex-direction: column; min-width: 0; }

.ad-topbar {
  background: #fff;
  padding: 0 24px;
  height: 60px;
  display: flex; align-items: center; justify-content: space-between;
  box-shadow: 0 1px 4px rgba(0,0,0,.08);
}
.ad-page-title { font-size: 16px; font-weight: 600; color: #1a2236; }
.ad-topbar-right { display: flex; align-items: center; gap: 16px; }
.ad-user-name { font-size: 14px; color: #4a5568; }
.ad-role-badge { font-size: 11px; font-weight: 700; padding: 3px 10px; border-radius: 20px; white-space: nowrap; }
.ad-role-super { background: #fee2e2; color: #991b1b; }
.ad-role-admin { background: #dbeafe; color: #1e40af; }
.ad-back-btn {
  padding: 6px 14px; background: #f0f2f5;
  border: 1px solid #d1d5db; border-radius: 6px;
  color: #374151; font-size: 13px; cursor: pointer;
  transition: background .2s;
}
.ad-back-btn:hover { background: #e2e8f0; }

.ad-content { flex: 1; padding: 24px; overflow-y: auto; }
</style>
