<template>

  <div class="um-root">

    <!-- ══════════ بخش ادمین‌ها ══════════ -->

    <div class="um-card um-admins-card">

      <div class="um-card-header">

        <span class="um-card-title">مدیریت ادمین‌ها</span>

        <button class="um-btn um-btn-sm um-btn-ghost" @click="loadAdmins">🔄</button>

      </div>

      <!-- ادمین ستاد -->

      <template v-if="isSuperAdmin">

        <div class="um-admin-section">

          <div class="um-admin-level-header um-level-hq">ادمین ستاد</div>

          <div class="um-admin-list">

            <div v-if="hqAdmins.length === 0" class="um-empty-note">هیچ ادمین ستادی تعریف نشده.</div>

            <div v-for="a in hqAdmins" :key="a.national_code" class="um-admin-row">

              <div class="um-admin-info">

                <span class="um-admin-name">{{ a.full_name || a.national_code }}</span>

                <span class="um-admin-nc">{{ a.national_code }}</span>

                <span class="um-admin-level-badge um-level-hq">ادمین ستاد</span>

              </div>

              <button class="um-btn um-btn-danger um-btn-xs" @click="doRemoveAdmin(a, 'headquarter')" :disabled="a._removing">

                {{ a._removing ? '...' : '✕' }}

              </button>

            </div>

          </div>

          <div v-if="showAddHQ" class="um-add-admin-form">

            <div class="um-admin-lookup">
              <input v-model.trim="adminLookupCode" class="um-input" inputmode="numeric" maxlength="10"
                     placeholder="کد ملی ۱۰ رقمی کاربر" aria-label="کد ملی کاربر"
                     @input="clearAdminLookup" @keyup.enter="findAdminUser" />
              <button class="um-btn um-btn-primary um-btn-sm" type="button"
                      :disabled="findingAdminUser || !/^\d{10}$/.test(adminLookupCode)"
                      @click="findAdminUser">
                {{ findingAdminUser ? 'در حال جستجو...' : 'جستجوی کاربر' }}
              </button>
            </div>
            <div v-if="foundAdminUser" class="um-admin-found">
              کاربر یافت شد: <strong>{{ foundAdminUser.full_name }}</strong>
              <span v-if="foundAdminUser.position"> — {{ foundAdminUser.position }}</span>
              <span> ({{ foundAdminUser.national_code }})</span>
            </div>
            <div v-if="adminLookupError" class="um-error-msg">{{ adminLookupError }}</div>

            <div class="um-add-form-actions">

              <button class="um-btn um-btn-primary um-btn-sm" @click="doAddAdmin('headquarter')"  :disabled="savingAdmin || !foundAdminUser">

                {{ savingAdmin ? '...' : '✔ ثبت' }}

              </button>

              <button class="um-btn um-btn-sm" @click="showAddHQ = false">انصراف</button>

            </div>

            <div v-if="adminError" class="um-error-msg">{{ adminError }}</div>

          </div>

          <button v-else class="um-add-btn" @click="openAddAdmin('hq')">+ افزودن ادمین ستاد</button>

        </div>

      </template>

      <!-- ادمین استان -->

      <template v-if="canManageProvinceAdmins">

        <div class="um-admin-section">

          <div class="um-admin-level-header um-level-province">ادمین استان</div>

          <div class="um-admin-list">

            <div v-if="provinceAdmins.length === 0" class="um-empty-note">هیچ ادمین استانی تعریف نشده.</div>

            <div v-for="a in provinceAdmins" :key="a.national_code + a.province_code" class="um-admin-row">

              <div class="um-admin-info">

                <span class="um-admin-name">{{ a.full_name || a.national_code }}</span>

                <span class="um-admin-level-badge um-level-province">ادمین استان</span>

                <span class="um-admin-zone-badge um-badge-province">{{ a.province_name }}</span>

              </div>

              <button class="um-btn um-btn-danger um-btn-xs" @click="doRemoveAdmin(a, 'province')" :disabled="a._removing">

                {{ a._removing ? '...' : '✕' }}

              </button>

            </div>

          </div>

          <div v-if="showAddProvince" class="um-add-admin-form">

            <div class="um-admin-lookup">
              <input v-model.trim="adminLookupCode" class="um-input" inputmode="numeric" maxlength="10"
                     placeholder="کد ملی ۱۰ رقمی کاربر" aria-label="کد ملی کاربر"
                     @input="clearAdminLookup" @keyup.enter="findAdminUser" />
              <button class="um-btn um-btn-primary um-btn-sm" type="button"
                      :disabled="findingAdminUser || !/^\d{10}$/.test(adminLookupCode)"
                      @click="findAdminUser">
                {{ findingAdminUser ? 'در حال جستجو...' : 'جستجوی کاربر' }}
              </button>
            </div>
            <div v-if="foundAdminUser" class="um-admin-found">
              کاربر یافت شد: <strong>{{ foundAdminUser.full_name }}</strong>
              <span v-if="foundAdminUser.position"> — {{ foundAdminUser.position }}</span>
              <span> ({{ foundAdminUser.national_code }})</span>
            </div>
            <div v-if="adminLookupError" class="um-error-msg">{{ adminLookupError }}</div>

            <select v-model="newAdmin.province_code" class="um-select">

              <option value="">انتخاب استان...</option>

              <option v-for="p in provinces" :key="p.code" :value="p.code">{{ p.name }}</option>

            </select>

            <div class="um-add-form-actions">

              <button class="um-btn um-btn-primary um-btn-sm" @click="doAddAdmin('province')"  :disabled="savingAdmin || !foundAdminUser">

                {{ savingAdmin ? '...' : '✔ ثبت' }}

              </button>

              <button class="um-btn um-btn-sm" @click="showAddProvince = false">انصراف</button>

            </div>

            <div v-if="adminError" class="um-error-msg">{{ adminError }}</div>

          </div>

          <button v-else class="um-add-btn" @click="openAddAdmin('province')">+ افزودن ادمین استان</button>

        </div>

      </template>

      <!-- ادمین منطقه -->

      <template v-if="canManageRegionAdmins">

        <div class="um-admin-section">

          <div class="um-admin-level-header um-level-region">ادمین منطقه</div>

          <div class="um-admin-list">

            <div v-if="regionAdmins.length === 0" class="um-empty-note">هیچ ادمین منطقه‌ای تعریف نشده.</div>

            <div v-for="a in regionAdmins" :key="a.national_code + a.province_code + a.region_code" class="um-admin-row">

              <div class="um-admin-info">

                <span class="um-admin-name">{{ a.full_name || a.national_code }}</span>

                <span class="um-admin-level-badge um-level-region">ادمین منطقه</span>

                <span class="um-admin-zone-badge um-badge-region">{{ a.province_name }} / {{ a.region_name }}</span>

              </div>

              <button class="um-btn um-btn-danger um-btn-xs" @click="doRemoveAdmin(a, 'region')" :disabled="a._removing">

                {{ a._removing ? '...' : '✕' }}

              </button>

            </div>

          </div>

          <div v-if="showAddRegion" class="um-add-admin-form">

            <div class="um-admin-lookup">
              <input v-model.trim="adminLookupCode" class="um-input" inputmode="numeric" maxlength="10"
                     placeholder="کد ملی ۱۰ رقمی کاربر" aria-label="کد ملی کاربر"
                     @input="clearAdminLookup" @keyup.enter="findAdminUser" />
              <button class="um-btn um-btn-primary um-btn-sm" type="button"
                      :disabled="findingAdminUser || !/^\d{10}$/.test(adminLookupCode)"
                      @click="findAdminUser">
                {{ findingAdminUser ? 'در حال جستجو...' : 'جستجوی کاربر' }}
              </button>
            </div>
            <div v-if="foundAdminUser" class="um-admin-found">
              کاربر یافت شد: <strong>{{ foundAdminUser.full_name }}</strong>
              <span v-if="foundAdminUser.position"> — {{ foundAdminUser.position }}</span>
              <span> ({{ foundAdminUser.national_code }})</span>
            </div>
            <div v-if="adminLookupError" class="um-error-msg">{{ adminLookupError }}</div>

            <select v-model="newAdmin.region_province_code" class="um-select" @change="loadRegionRegions">

              <option value="">انتخاب استان...</option>

              <option v-for="p in allowedProvincesForRegionAdmin" :key="p.code" :value="p.code">{{ p.name }}</option>

            </select>

            <select v-model="newAdmin.region_code" class="um-select" :disabled="!newAdmin.region_province_code || loadingRegionRegions">

              <option value="">{{ loadingRegionRegions ? 'در حال بارگذاری...' : 'انتخاب منطقه...' }}</option>

              <option v-for="r in regionRegions" :key="r.code" :value="r.code">{{ r.name }}</option>

            </select>

            <div class="um-add-form-actions">

              <button class="um-btn um-btn-primary um-btn-sm" @click="doAddAdmin('region')"  :disabled="savingAdmin || !foundAdminUser">

                {{ savingAdmin ? '...' : '✔ ثبت' }}

              </button>

              <button class="um-btn um-btn-sm" @click="showAddRegion = false">انصراف</button>

            </div>

            <div v-if="adminError" class="um-error-msg">{{ adminError }}</div>

          </div>

          <button v-else class="um-add-btn" @click="openAddAdmin('region')">+ افزودن ادمین منطقه</button>

        </div>

      </template>

    </div>

    <!-- ══════════ جدول کاربران ══════════ -->

    <div class="um-filters">

      <input v-model.trim="search" class="um-input" placeholder="جستجو در همه کاربران (نام، کد ملی یا بخشی از متن)..." @keyup.enter="loadUsers" />

      <select v-model="filterProvince" class="um-select" aria-label="فیلتر استان کاربران">
        <option value="">همه استان‌ها</option>
        <option v-for="p in filterProvinces" :key="p.code" :value="p.code">{{ p.name }}</option>
      </select>

      <select v-model="filterRegion" class="um-select" aria-label="فیلتر منطقه کاربران"
              :disabled="!filterProvince || filterRegionsLoading">
        <option value="">همه مناطق</option>
        <option v-for="r in filterRegions" :key="r.code" :value="r.code">{{ r.name }}</option>
      </select>

      <select v-model="roleFilter" class="um-select um-role-filter" aria-label="فیلتر نقش کاربران">
        <option value="">همه نقش‌ها</option>
        <option value="superadmin">سوپر ادمین</option>
        <option value="admin_headquarter">ادمین ستاد</option>
        <option value="admin_province">ادمین استان</option>
        <option value="admin_region">ادمین منطقه</option>
        <option value="project_manager">مدیر پروژه</option>
        <option value="security">مسئول حراست</option>
        <option value="user">کاربر عادی</option>
      </select>

      <button class="um-btn um-btn-primary" @click="loadUsers" :disabled="loading">🔄 {{ loading ? 'در حال جستجو...' : 'به‌روزرسانی و جستجو' }}</button>

    </div>

    <div class="um-card">

      <div v-if="loading"                 class="um-state"><div class="um-spinner"></div> در حال بارگذاری...</div>

      <div v-else-if="error"              class="um-state um-error">⚠ {{ error }}</div>

      <div v-else-if="filtered.length === 0" class="um-state">کاربری یافت نشد.</div>

      <div v-else class="um-table-section">

        <div class="um-table-wrap">

        <table class="um-table">

          <thead>

            <tr>

              <th>#</th><th>نام کامل</th><th>کد ملی</th><th>سمت</th><th>کد پست سازمانی</th><th>استان / منطقه</th><th>نقش</th><th>محل اشتغال</th><th>عملیات</th>

            </tr>

          </thead>

          <tbody>

            <tr v-for="(u, i) in paginatedUsers" :key="u.id || i">

              <td>{{ ((page - 1) * perPage) + i + 1 }}</td>

              <td>{{ u.full_name || '—' }}</td>

              <td>{{ u.national_code || '—' }}</td>

              <td>{{ u.position || '—' }}</td>

              <td>{{ u.org_position_code || '—' }}</td>

              <td>

                <span v-if="u.province_code || u.region_code" class="um-zone-codes">

                  <span v-if="u.province_code" class="um-zone-code-badge">{{ u.province_name || provinceName(u.province_code) }}</span>

                  <span v-if="u.region_code"   class="um-zone-code-badge um-zone-code-region">{{ u.region_name || u.region_code }}</span>

                </span>

                <span v-else class="um-no-zone">—</span>

              </td>

              <td>

                <span v-for="r in u.roles" :key="r.label" :class="['um-role-chip', 'um-role-' + r.type]">

                  {{ r.label }}

                </span>

              </td>
<td>

                 {{ u.location || '—' }}

              </td>
              <td>

                <button v-if="hasEditAccess" class="um-btn um-btn-sm" @click="openEdit(u)">✏ ویرایش</button>

              </td>

            </tr>

          </tbody>

        </table>

        </div>

        <div class="um-pagination">
          <div class="um-pagination-info">
            نمایش
            {{ filtered.length ? ((page - 1) * perPage) + 1 : 0 }}
            تا
            {{ Math.min(page * perPage, filtered.length) }}
            از
            {{ filtered.length }}
          </div>

          <div class="um-pagination-controls">
            <button
              class="um-page-btn"
              :disabled="page === 1"
              @click="page = 1"
              title="صفحه اول"
            >
              «
            </button>

            <button
              class="um-page-btn"
              :disabled="page === 1"
              @click="page--"
              title="صفحه قبل"
            >
              ‹
            </button>

            <button
              v-for="p in visiblePages"
              :key="p"
              :class="['um-page-btn', { active: page === p }]"
              @click="page = p"
            >
              {{ p }}
            </button>

            <button
              class="um-page-btn"
              :disabled="page === totalPages"
              @click="page++"
              title="صفحه بعد"
            >
              ›
            </button>

            <button
              class="um-page-btn"
              :disabled="page === totalPages"
              @click="page = totalPages"
              title="صفحه آخر"
            >
              »
            </button>
          </div>

          <select v-model.number="perPage" class="um-page-size" aria-label="تعداد رکورد در صفحه">
            <option :value="10">10 رکورد</option>
            <option :value="20">20 رکورد</option>
            <option :value="50">50 رکورد</option>
            <option :value="100">100 رکورد</option>
          </select>
        </div>

      </div>

    </div>

    <!-- ══════════ مودال ویرایش PM/SO ══════════ -->

    <div v-if="editUser" class="um-overlay" @click.self="closeModal">

      <div class="um-modal">

        <div class="um-modal-header">

          <span class="um-modal-title">{{ editUser.full_name }}</span>

          <button class="um-close-btn" @click="closeModal">✕</button>

        </div>

        <div class="um-modal-body">

          <div class="um-info-row"><span class="um-info-label">کد ملی:</span><span>{{ editUser.national_code }}</span></div>

          <div class="um-info-row"><span class="um-info-label">سمت:</span><span>{{ editUser.position || '—' }}</span></div>

          <div class="um-info-row"><span class="um-info-label">کد پست سازمانی:</span><span>{{ editUser.org_position_code || '—' }}</span></div>

          <div class="um-info-row"><span class="um-info-label">محل اشتغال:</span><span>{{ editUser.location || '—' }}</span></div>

          <!-- ── سوپر ادمین: وضعیت is_admin ── -->

          <div v-if="isSuperAdmin" class="um-section">

            <div class="um-section-title">سوپر ادمین سامانه</div>

            <label class="um-admin-toggle">

              <input type="checkbox" v-model="editIsAdmin" />

              <span>دسترسی کامل سوپر ادمین</span>

            </label>

            <div class="um-section-actions">

              <button class="um-btn um-btn-primary um-btn-sm" @click="saveAdminRole" :disabled="savingAdminFlag">

                {{ savingAdminFlag ? 'در حال ذخیره...' : '💾 ذخیره' }}

              </button>

            </div>

            <div v-if="adminFlagError" class="um-error-msg">{{ adminFlagError }}</div>

          </div>

          <!-- ── مدیر پروژه: دسترسی بر اساس محدوده ادمین ── -->

          <div v-if="canManagePM" class="um-section">

            <div class="um-section-title">مدیر پروژه</div>

            <div v-if="pmRoles.length === 0" class="um-empty-note">هیچ سامانه‌ای ندارد.</div>

            <div v-for="r in pmRoles" :key="r.system_code + r.zone + r.province_code + r.region_code" class="um-role-row">

              <div class="um-role-info">

                <span class="um-role-zone-badge">{{ zoneLabel(r.zone) }}</span>

                <span class="um-role-sys">{{ r.system }}</span>

                <span v-if="r.province_code" class="um-role-loc">{{ r.province_code }}</span>

                <span v-if="r.region_code"   class="um-role-loc">/ {{ r.region_code }}</span>

              </div>

              <button class="um-btn um-btn-danger um-btn-xs" @click="removePM(r)" :disabled="r._removing">

                {{ r._removing ? '...' : '✕ حذف' }}

              </button>

            </div>

            <div v-if="showAddPM" class="um-add-form">

              <select v-model="newPM.system_code" class="um-select">

                <option value="">انتخاب سامانه...</option>

                <option v-for="s in systems" :key="s.code" :value="s.code">{{ s.name }}</option>

              </select>

              <select v-model="newPM.zone_type" class="um-select" @change="onPMZoneChange">

                <option value="">انتخاب حوزه...</option>

                <option v-for="z in allowedZones" :key="z.value" :value="z.value">{{ z.label }}</option>

              </select>

              <template v-if="newPM.zone_type === 'province' || newPM.zone_type === 'region'">

                <select v-model="newPM.province_code" class="um-select" @change="onPMProvinceChange">

                  <option value="">انتخاب استان...</option>

                  <option v-for="p in allowedProvincesForPM" :key="p.code" :value="p.code">{{ p.name }}</option>

                </select>

              </template>

              <template v-if="newPM.zone_type === 'region'">

                <select v-model="newPM.region_code" class="um-select" :disabled="pmRegionsLoading || !newPM.province_code">

                  <option value="">{{ pmRegionsLoading ? 'در حال بارگذاری...' : 'انتخاب منطقه...' }}</option>

                  <option v-for="r in pmRegions" :key="r.code" :value="r.code">{{ r.name }}</option>

                </select>

              </template>

              <div class="um-add-form-actions">

                <button class="um-btn um-btn-primary um-btn-sm" @click="savePM" :disabled="savingPM">

                  {{ savingPM ? '...' : '✔ ثبت' }}

                </button>

                <button class="um-btn um-btn-sm" @click="showAddPM = false">انصراف</button>

              </div>

              <div v-if="pmError" class="um-error-msg">{{ pmError }}</div>

            </div>

            <button v-else class="um-add-btn" @click="openAddPM">+ افزودن مدیر پروژه</button>

          </div>

          <!-- ── منطقه کاربر ── -->

          <div v-if="hasEditAccess" class="um-section">

            <div class="um-section-title">منطقه کاربر</div>

            <div class="um-info-row">

              <span class="um-info-label">استان:</span>

              <span>{{ editUser.province_name || editUser.province_code || '—' }}</span>

            </div>

            <div class="um-info-row">

              <span class="um-info-label">منطقه:</span>

              <span>{{ editUser.region_name || editUser.region_code || '—' }}</span>

            </div>

            <div v-if="showEditZone" class="um-add-form">

              <select v-model="newZone.province_code" class="um-select" @change="onZoneProvinceChange">

                <option value="">انتخاب استان...</option>

                <option v-for="p in allowedProvincesForSO" :key="p.code" :value="p.code">{{ p.name }}</option>

              </select>

              <select v-model="newZone.region_code" class="um-select" :disabled="zoneRegionsLoading || !newZone.province_code">

                <option value="">{{ zoneRegionsLoading ? 'در حال بارگذاری...' : 'انتخاب منطقه...' }}</option>

                <option v-for="r in zoneRegions" :key="r.code" :value="r.code">{{ r.name }}</option>

              </select>

              <div class="um-add-form-actions">

                <button class="um-btn um-btn-primary um-btn-sm" @click="saveUserZone" :disabled="savingZone">

                  {{ savingZone ? '...' : '✔ ثبت' }}

                </button>

                <button class="um-btn um-btn-sm" @click="showEditZone = false">انصراف</button>

              </div>

              <div v-if="zoneError" class="um-error-msg">{{ zoneError }}</div>

            </div>

            <button v-else class="um-add-btn" @click="openEditZone">✏ ویرایش منطقه</button>

          </div>

          <!-- ── مسئول حراست ── -->

          <div class="um-section">

            <div class="um-section-title">مسئول حراست</div>

            <div v-if="soRoles.length === 0" class="um-empty-note">هیچ حوزه‌ای ندارد.</div>

            <div v-for="r in soRoles" :key="r.zone + r.province + r.region" class="um-role-row">

              <div class="um-role-info">

                <span class="um-role-zone-badge um-zone-security">{{ zoneLabel(r.zone) }}</span>

                <span v-if="r.province" class="um-role-sys">{{ r.province }}</span>

                <span v-if="r.region"   class="um-role-sys">/ {{ r.region }}</span>

              </div>

              <button class="um-btn um-btn-danger um-btn-xs" @click="removeSO(r)" :disabled="r._removing">

                {{ r._removing ? '...' : '✕ حذف' }}

              </button>

            </div>

            <div v-if="showAddSO" class="um-add-form">

              <select v-model="newSO.zone_type" class="um-select" @change="onSOZoneChange">

                <option value="">انتخاب حوزه...</option>

                <option v-for="z in allowedZones" :key="z.value" :value="z.value">{{ z.label }}</option>

              </select>

              <template v-if="newSO.zone_type === 'province' || newSO.zone_type === 'region'">

                <select v-model="newSO.province_code" class="um-select" @change="onSOProvinceChange">

                  <option value="">انتخاب استان...</option>

                  <option v-for="p in allowedProvincesForSO" :key="p.code" :value="p.code">{{ p.name }}</option>

                </select>

              </template>

              <template v-if="newSO.zone_type === 'region'">

                <select v-model="newSO.region_code" class="um-select" :disabled="soRegionsLoading || !newSO.province_code">

                  <option value="">{{ soRegionsLoading ? 'در حال بارگذاری...' : 'انتخاب منطقه...' }}</option>

                  <option v-for="r in soRegions" :key="r.code" :value="r.code">{{ r.name }}</option>

                </select>

              </template>

              <div class="um-add-form-actions">

                <button class="um-btn um-btn-primary um-btn-sm" @click="saveSO" :disabled="savingSO">

                  {{ savingSO ? '...' : '✔ ثبت' }}

                </button>

                <button class="um-btn um-btn-sm" @click="showAddSO = false">انصراف</button>

              </div>

              <div v-if="soError" class="um-error-msg">{{ soError }}</div>

            </div>

            <button v-else class="um-add-btn" @click="openAddSO">+ افزودن مسئول حراست</button>

          </div>

        </div>

      </div>

    </div>

  </div>

</template>

<script>

import { mapGetters } from 'vuex'

const ZONE_LABEL = { region: 'منطقه', province: 'استان', headquarter: 'ستاد' }

export default {

  name: 'UserManagement',

  data() {

    return {

      search: '',
      roleFilter: '',
      adminLookupCode: '',
      foundAdminUser: null,
      findingAdminUser: false,
      adminLookupError: '',
      filterProvince: '',
      filterRegion: '',
      filterRegions: [],
      filterRegionsLoading: false,
      page: 1,
      perPage: 10,

      // ── ادمین‌ها ──

      showAddHQ:              false,

      showAddProvince:        false,

      showAddRegion:          false,

      newAdmin:               { hq_nc: '', province_nc: '', province_code: '', region_nc: '', region_province_code: '', region_code: '' },

      savingAdmin:            false,

      adminError:             null,

      regionRegions:          [],

      loadingRegionRegions:   false,

      // ── مودال ویرایش ──

      editUser:       null,

      editIsAdmin:    false,

      savingAdminFlag:false,

      adminFlagError: null,

      showAddPM:        false,

      newPM:            { system_code: '', zone_type: '', province_code: '', region_code: '' },

      savingPM:         false,

      pmError:          null,

      pmRegions:        [],

      pmRegionsLoading: false,

      showAddSO:        false,

      newSO:            { zone_type: '', province_code: '', region_code: '' },

      savingSO:         false,

      soError:          null,

      soRegions:        [],

      soRegionsLoading: false,

      showEditZone:     false,

      newZone:          { province_code: '', region_code: '' },

      savingZone:       false,

      zoneError:        null,

      zoneRegions:      [],

      zoneRegionsLoading: false,

    }

  },

  computed: {

    ...mapGetters({

      list:             'admin/users',

      loading:          'admin/loading',

      error:            'admin/error',

      systems:          'admin/systems',

      provinces:        'admin/provinces',

      myAdminInfo:      'admin/myAdminInfo',

      adminAssignments: 'admin/adminAssignments',

      currentUser:      'currentUser',

    }),

    filterProvinces() {
      if (this.isSuperAdmin || this.hasHQAdminRole) return this.provinces
      const scopes = new Set([
        ...this.myProvinceAssignments.map(a => a.province_code),
        ...this.myRegionAssignments.map(a => a.province_code),
      ])
      return this.provinces.filter(p => scopes.has(p.code))
    },

    filtered() {
      // API already applies search, role and location filters before LIMIT 1000.
      return this.list
    },

    totalPages() {
      return Math.max(1, Math.ceil(this.filtered.length / this.perPage))
    },

    paginatedUsers() {
      const start = (this.page - 1) * this.perPage
      return this.filtered.slice(start, start + this.perPage)
    },

    visiblePages() {
      const pages = []
      const start = Math.max(1, this.page - 2)
      const end = Math.min(this.totalPages, this.page + 2)

      for (let i = start; i <= end; i++) {
        pages.push(i)
      }

      return pages
    },

    // سطح دسترسی کاربر جاری

    isSuperAdmin()           { return this.myAdminInfo?.is_superadmin === true },

    myAssignments()          { return this.myAdminInfo?.assignments || [] },

    hasHQAdminRole()         { return this.myAssignments.some(a => a.level === 'headquarter') },

    myProvinceAssignments()  { return this.myAssignments.filter(a => a.level === 'province') },

    myRegionAssignments()    { return this.myAssignments.filter(a => a.level === 'region') },

    canManageProvinceAdmins(){ return this.isSuperAdmin || this.hasHQAdminRole },

    canManageRegionAdmins()  { return this.isSuperAdmin || this.hasHQAdminRole || this.myProvinceAssignments.length > 0 },

    // از isAnyAdmin در localStorage استفاده می‌کنیم تا قبل از لود myAdminInfo هم دکمه ویرایش نشان داده شود

    hasEditAccess()          { return !!(this.currentUser?.isAnyAdmin) || this.myAssignments.length > 0 },

    canManagePM()            { return this.hasEditAccess },

    // لیست ادمین‌ها به تفکیک سطح

    hqAdmins()       { return this.adminAssignments.filter(a => a.level === 'headquarter') },

    provinceAdmins() { return this.adminAssignments.filter(a => a.level === 'province') },

    regionAdmins()   { return this.adminAssignments.filter(a => a.level === 'region') },

    // حوزه‌هایی که کاربر جاری می‌تواند مدیریت کند (برای PM/SO)

    allowedZones() {

      const all = [

        { value: 'headquarter', label: 'ستاد' },

        { value: 'province',    label: 'استان' },

        { value: 'region',      label: 'منطقه' },

      ]

      if (this.isSuperAdmin) return all

      const levels = new Set(this.myAssignments.map(a => a.level))

      if (levels.has('headquarter')) return all

      if (levels.has('province')) return [

        { value: 'province', label: 'استان' },

        { value: 'region',   label: 'منطقه' },

      ]

      if (levels.has('region')) return [{ value: 'region', label: 'منطقه' }]

      // اگر myAdminInfo هنوز لود نشده ولی کاربر isAnyAdmin است، همه گزینه‌ها را نشان بده

      if (this.currentUser?.isAnyAdmin && !this.myAdminInfo) return all

      return []

    },

    // استان‌های مجاز برای PM

    allowedProvincesForPM() {

      if (this.isSuperAdmin || this.hasHQAdminRole) return this.provinces

      if (this.myProvinceAssignments.length) {

        const codes = new Set(this.myProvinceAssignments.map(a => a.province_code))

        return this.provinces.filter(p => codes.has(p.code))

      }

      if (this.myRegionAssignments.length) {

        const codes = new Set(this.myRegionAssignments.map(a => a.province_code))

        return this.provinces.filter(p => codes.has(p.code))

      }

      return this.provinces

    },

    // استان‌های مجاز برای SO

    allowedProvincesForSO() { return this.allowedProvincesForPM },

    // استان‌های مجاز برای ادمین منطقه

    allowedProvincesForRegionAdmin() {

      if (this.isSuperAdmin || this.hasHQAdminRole) return this.provinces

      if (this.myProvinceAssignments.length) {

        const codes = new Set(this.myProvinceAssignments.map(a => a.province_code))

        return this.provinces.filter(p => codes.has(p.code))

      }

      return this.provinces

    },

    // نقش‌های PM و SO در مودال

    pmRoles() { return (this.editUser?.roles || []).filter(r => r.type === 'project_manager') },

    soRoles() { return (this.editUser?.roles || []).filter(r => r.type === 'security') },

  },

  watch: {
    async filterProvince(code) {
      this.filterRegion = ''
      this.filterRegions = []
      this.filterRegionsLoading = !!code
      if (!code) return
      try {
        const result = await this.$store.dispatch('admin/fetchRegions', code)
        if (this.filterProvince === code) this.filterRegions = result
      } catch {
        if (this.filterProvince === code) this.filterRegions = []
      } finally {
        if (this.filterProvince === code) this.filterRegionsLoading = false
      }
    },

    perPage() {
      this.page = 1
    },

    totalPages(newValue) {
      if (this.page > newValue) this.page = newValue
    },
  },

  methods: {

    provinceName(code) {

      const p = this.provinces.find(x => x.code === code)

      return p ? p.name : code

    },

    zoneLabel(z) { return ZONE_LABEL[z] || z },

    loadUsers() {
      this.page = 1
      return this.$store.dispatch('admin/fetchUsers', {
        search: this.search.trim(),
        role: this.roleFilter,
        province_code: this.filterProvince,
        region_code: this.filterRegion,
      })
    },

    load() {

      this.loadUsers()

      this.$store.dispatch('admin/fetchSystems')

      this.$store.dispatch('admin/fetchProvinces')

      this.$store.dispatch('admin/fetchMyAdminInfo')

      this.$store.dispatch('admin/fetchAdminAssignments')

    },

    loadAdmins() {

      this.$store.dispatch('admin/fetchAdminAssignments')

    },

    // ── ادمین‌ها ──

    openAddAdmin(type) {

      this.adminError = null

      this.showAddHQ = this.showAddProvince = this.showAddRegion = false

      this.newAdmin = { hq_nc: '', province_nc: '', province_code: '', region_nc: '', region_province_code: '', region_code: '' }
      this.adminLookupCode = ''
      this.foundAdminUser = null
      this.adminLookupError = ''

      this.regionRegions = []

      if (type === 'hq')       this.showAddHQ       = true

      if (type === 'province') this.showAddProvince  = true

      if (type === 'region')   this.showAddRegion    = true

    },

    clearAdminLookup() {
      this.foundAdminUser = null
      this.adminLookupError = ''
    },

    async findAdminUser() {
      const code = this.adminLookupCode.trim()
      this.foundAdminUser = null
      this.adminLookupError = ''
      if (!/^\d{10}$/.test(code)) {
        this.adminLookupError = 'کد ملی باید ۱۰ رقم باشد'
        return
      }
      this.findingAdminUser = true
      try {
        const user = await this.$store.dispatch('admin/findUserByNationalCode', code)
        if (this.adminLookupCode.trim() === code) this.foundAdminUser = user
      } catch (e) {
        if (this.adminLookupCode.trim() === code) {
          this.adminLookupError = e.message || 'کاربر یافت نشد'
        }
      } finally {
        this.findingAdminUser = false
      }
    },

    async loadRegionRegions() {

      this.newAdmin.region_code = ''; this.regionRegions = []

      if (!this.newAdmin.region_province_code) return

      this.loadingRegionRegions = true

      try { this.regionRegions = await this.$store.dispatch('admin/fetchRegions', this.newAdmin.region_province_code) }

      finally { this.loadingRegionRegions = false }

    },

    async doAddAdmin(level) {

      this.adminError = null

      let nc = '', prov = '', reg = ''

      if (level === 'headquarter') {

        nc = this.foundAdminUser?.national_code || ''

        if (!nc) { this.adminError = 'ابتدا کد ملی را جستجو و کاربر را انتخاب کنید'; return }

      } else if (level === 'province') {

        nc   = this.foundAdminUser?.national_code || ''

        prov = this.newAdmin.province_code

        if (!nc)   { this.adminError = 'ابتدا کد ملی را جستجو و کاربر را انتخاب کنید'; return }

        if (!prov) { this.adminError = 'استان را انتخاب کنید'; return }

      } else if (level === 'region') {

        nc   = this.foundAdminUser?.national_code || ''

        prov = this.newAdmin.region_province_code

        reg  = this.newAdmin.region_code

        if (!nc)   { this.adminError = 'ابتدا کد ملی را جستجو و کاربر را انتخاب کنید'; return }

        if (!prov) { this.adminError = 'استان را انتخاب کنید'; return }

        if (!reg)  { this.adminError = 'منطقه را انتخاب کنید'; return }

      }

      this.savingAdmin = true

      try {

        await this.$store.dispatch('admin/setAdminAssignment', {

          national_code: nc, level, province_code: prov, region_code: reg,

        })

        await this.loadAdmins()

        this.showAddHQ = this.showAddProvince = this.showAddRegion = false

      } catch (e) { this.adminError = e.message || 'خطا' }

      finally { this.savingAdmin = false }

    },

    async doRemoveAdmin(a, level) {

      this.$set(a, '_removing', true)

      try {

        await this.$store.dispatch('admin/removeAdminAssignment', {

          national_code: a.national_code, level,

          province_code: a.province_code || '', region_code: a.region_code || '',

        })

        await this.loadAdmins()

      } catch { alert('خطا در حذف') }

      finally { this.$set(a, '_removing', false) }

    },

    // ── مودال ویرایش ──

    openEdit(u) {

      this.editUser     = u

      this.editIsAdmin  = !!(u.is_admin)

      this.adminFlagError = this.pmError = this.soError = null

      this.showAddPM    = this.showAddSO = false

      this.newPM = { system_code: '', zone_type: '', province_code: '', region_code: '' }

      this.newSO = { zone_type: '', province_code: '', region_code: '' }

    },

    closeModal() { this.editUser = null },

    async saveAdminRole() {

      this.savingAdminFlag = true; this.adminFlagError = null

      try {

        await this.$store.dispatch('admin/updateUserRoles', {

          userId: this.editUser.national_code,

          roles:  this.editIsAdmin ? ['ADMIN'] : [],

        })

        this.editUser.is_admin = this.editIsAdmin

        const roles = this.editUser.roles.filter(r => r.type !== 'superadmin')

        if (this.editIsAdmin) roles.unshift({ type: 'superadmin', label: 'سوپر ادمین' })

        if (!roles.length)    roles.push({ type: 'user', label: 'کاربر عادی' })

        this.$set(this.editUser, 'roles', roles)

      } catch { this.adminFlagError = 'خطا در ذخیره' }

      finally  { this.savingAdminFlag = false }

    },

    // An administrator assigned only to a region can manage only that region;
    // province/HQ/super admins keep their wider scopes.
    limitRegionsToAdminScope(regions, provinceCode) {
      if (this.isSuperAdmin || this.hasHQAdminRole
          || this.myProvinceAssignments.some(a => a.province_code === provinceCode)) return regions
      const allowed = new Set(this.myRegionAssignments
        .filter(a => a.province_code === provinceCode)
        .map(a => a.region_code))
      return regions.filter(r => allowed.has(r.code))
    },

    // ── مدیر پروژه ──

    openAddPM() {

      this.newPM = { system_code: '', zone_type: '', province_code: '', region_code: '' }

      this.pmError = null; this.pmRegions = []

      this.showAddPM = true

    },

    onPMZoneChange() {

      this.newPM.province_code = ''; this.newPM.region_code = ''; this.pmRegions = []

      // پیش‌پر کردن استان اگر فقط یک استان مجاز است

      if (this.allowedProvincesForPM.length === 1) {

        this.newPM.province_code = this.allowedProvincesForPM[0].code

        if (this.newPM.zone_type === 'region') this.onPMProvinceChange()

      }

    },

    async onPMProvinceChange() {

      this.newPM.region_code = ''; this.pmRegions = []

      if (!this.newPM.province_code) return

      this.pmRegionsLoading = true

      try {
        const regions = await this.$store.dispatch('admin/fetchRegions', this.newPM.province_code)
        this.pmRegions = this.limitRegionsToAdminScope(regions, this.newPM.province_code)
      }

      finally { this.pmRegionsLoading = false }

    },

    async savePM() {

      if (!this.newPM.system_code)                                                  { this.pmError = 'سامانه را انتخاب کنید'; return }

      if (!this.newPM.zone_type)                                                    { this.pmError = 'حوزه را انتخاب کنید'; return }

      if (this.newPM.zone_type !== 'headquarter' && !this.newPM.province_code)     { this.pmError = 'استان را انتخاب کنید'; return }

      if (this.newPM.zone_type === 'region'       && !this.newPM.region_code)       { this.pmError = 'منطقه را انتخاب کنید'; return }

      this.savingPM = true; this.pmError = null

      try {

        await this.$store.dispatch('admin/setProjectManager', {

          national_code: this.editUser.national_code,

          system_code:   this.newPM.system_code,

          zone_type:     this.newPM.zone_type,

          province_code: this.newPM.province_code,

          region_code:   this.newPM.region_code,

        })

        const sys  = this.systems.find(s => s.code === this.newPM.system_code)

        const prov = this.provinces.find(p => p.code === this.newPM.province_code)

        const reg  = this.pmRegions.find(r => r.code === this.newPM.region_code)

        const loc  = [prov?.name, reg?.name].filter(Boolean).join(' / ')

        const systemTitle = sys?.name || this.newPM.system_code

        const roles = this.editUser.roles.filter(r => r.type !== 'user')

        roles.push({

          type:         'project_manager',

          label:        'مدیر پروژه ' + systemTitle + ' - ' + ZONE_LABEL[this.newPM.zone_type] + (loc ? ` (${loc})` : ''),

          zone:         this.newPM.zone_type,

          province_code:this.newPM.province_code,

          region_code:  this.newPM.region_code,

          system:       systemTitle,

          system_code:  this.newPM.system_code,

        })

        this.$set(this.editUser, 'roles', roles)

        this.showAddPM = false

      } catch (e) { this.pmError = e.message || 'خطا' }

      finally { this.savingPM = false }

    },

    async removePM(role) {

      this.$set(role, '_removing', true)

      try {

        await this.$store.dispatch('admin/removeProjectManager', {

          national_code: this.editUser.national_code,

          system_code:   role.system_code,

          zone_type:     role.zone,

          province_code: role.province_code || '',

          region_code:   role.region_code   || '',

        })

        const roles = this.editUser.roles.filter(

          r => !(r.type === 'project_manager' && r.system_code === role.system_code &&

                 r.zone === role.zone && r.province_code === role.province_code && r.region_code === role.region_code)

        )

        if (!roles.length) roles.push({ type: 'user', label: 'کاربر عادی' })

        this.$set(this.editUser, 'roles', roles)

      } catch { alert('خطا در حذف') }

      finally { this.$set(role, '_removing', false) }

    },

    // ── مسئول حراست ──

    openAddSO() {

      this.newSO = { zone_type: '', province_code: '', region_code: '' }

      this.soError = null; this.soRegions = []

      this.showAddSO = true

    },

    onSOZoneChange() {

      this.newSO.province_code = ''; this.newSO.region_code = ''; this.soRegions = []

      if (this.allowedProvincesForSO.length === 1) {

        this.newSO.province_code = this.allowedProvincesForSO[0].code

        if (this.newSO.zone_type === 'region') this.onSOProvinceChange()

      }

    },

    async onSOProvinceChange() {

      this.newSO.region_code = ''; this.soRegions = []

      if (!this.newSO.province_code) return

      this.soRegionsLoading = true

      try {
        const regions = await this.$store.dispatch('admin/fetchRegions', this.newSO.province_code)
        this.soRegions = this.limitRegionsToAdminScope(regions, this.newSO.province_code)
      }

      finally { this.soRegionsLoading = false }

    },

    async saveSO() {

      if (!this.newSO.zone_type)                                                 { this.soError = 'حوزه را انتخاب کنید'; return }

      if (this.newSO.zone_type !== 'headquarter' && !this.newSO.province_code)  { this.soError = 'استان را انتخاب کنید'; return }

      if (this.newSO.zone_type === 'region'       && !this.newSO.region_code)    { this.soError = 'منطقه را انتخاب کنید'; return }

      this.savingSO = true; this.soError = null

      try {

        await this.$store.dispatch('admin/setSecurityOfficer', {

          national_code: this.editUser.national_code,

          zone_type:     this.newSO.zone_type,

          province:      this.newSO.province_code,

          region:        this.newSO.region_code,

        })

        const prov = this.provinces.find(p => p.code === this.newSO.province_code)

        const reg  = this.soRegions.find(r => r.code === this.newSO.region_code)

        const loc  = [prov?.name, reg?.name].filter(Boolean).join(' / ')

        const roles = this.editUser.roles.filter(r => r.type !== 'user')

        roles.push({

          type:     'security',

          label:    'مسئول حراست ' + ZONE_LABEL[this.newSO.zone_type] + (loc ? ` (${loc})` : ''),

          zone:     this.newSO.zone_type,

          province: this.newSO.province_code,

          region:   this.newSO.region_code,

        })

        this.$set(this.editUser, 'roles', roles)

        this.showAddSO = false

      } catch (e) { this.soError = e.message || 'خطا' }

      finally { this.savingSO = false }

    },

    async removeSO(role) {

      this.$set(role, '_removing', true)

      try {

        await this.$store.dispatch('admin/removeSecurityOfficer', {

          national_code: this.editUser.national_code,

          zone_type:     role.zone,

          province:      role.province || '',

          region:        role.region   || '',

        })

        const roles = this.editUser.roles.filter(

          r => !(r.type === 'security' && r.zone === role.zone && r.province === role.province && r.region === role.region)

        )

        if (!roles.length) roles.push({ type: 'user', label: 'کاربر عادی' })

        this.$set(this.editUser, 'roles', roles)

      } catch { alert('خطا در حذف') }

      finally { this.$set(role, '_removing', false) }

    },

    // ── منطقه کاربر ──

    openEditZone() {

      this.newZone = { province_code: this.editUser.province_code || '', region_code: this.editUser.region_code || '' }

      this.zoneError = null; this.zoneRegions = []

      if (this.newZone.province_code) this.onZoneProvinceChange()

      this.showEditZone = true

    },

    async onZoneProvinceChange() {

      this.newZone.region_code = ''; this.zoneRegions = []

      if (!this.newZone.province_code) return

      this.zoneRegionsLoading = true

      try { this.zoneRegions = await this.$store.dispatch('admin/fetchRegions', this.newZone.province_code) }

      finally { this.zoneRegionsLoading = false }

    },

    async saveUserZone() {

      if (!this.newZone.province_code) { this.zoneError = 'استان را انتخاب کنید'; return }

      this.savingZone = true; this.zoneError = null

      try {

        const res = await this.$store.dispatch('admin/setUserZone', {

          national_code: this.editUser.national_code,

          province_code: this.newZone.province_code,

          region_code:   this.newZone.region_code,

        })

        const provName = this.provinces.find(p => p.code === this.newZone.province_code)?.name || this.newZone.province_code

        const regName  = this.zoneRegions.find(r => r.code === this.newZone.region_code)?.name  || this.newZone.region_code || ''

        this.$set(this.editUser, 'province_code',  this.newZone.province_code)

        this.$set(this.editUser, 'region_code',    this.newZone.region_code)

        this.$set(this.editUser, 'province_name',  provName)

        this.$set(this.editUser, 'region_name',    regName)

        // به‌روز کردن ردیف در لیست

        const u = this.list.find(x => x.national_code === this.editUser.national_code)

        if (u) {

          this.$set(u, 'province_code',  this.newZone.province_code)

          this.$set(u, 'region_code',    this.newZone.region_code)

          this.$set(u, 'province_name',  provName)

          this.$set(u, 'region_name',    regName)

        }

        this.showEditZone = false

      } catch (e) { this.zoneError = e.message || 'خطا' }

      finally { this.savingZone = false }

    },

  },

  created() { this.load() },


}

</script>

<style scoped>

.um-root { display:flex; flex-direction:column; gap:20px; }

/* ── کارت ادمین‌ها ── */

.um-admins-card { padding:0; overflow:hidden; }

.um-card-header { display:flex; align-items:center; justify-content:space-between; padding:14px 20px; border-bottom:1px solid #e5e7eb; }

.um-card-title  { font-size:15px; font-weight:700; color:#1a2236; }

.um-admin-section { padding:14px 20px; border-bottom:1px solid #f3f4f6; }

.um-admin-section:last-child { border-bottom:none; }

.um-admin-level-header { font-size:12px; font-weight:700; padding:3px 10px; border-radius:20px; display:inline-block; margin-bottom:10px; }

.um-level-hq       { background:#fef3c7; color:#92400e; }

.um-level-province { background:#dbeafe; color:#1e40af; }

.um-level-region   { background:#ede9fe; color:#5b21b6; }

.um-admin-list { display:flex; flex-direction:column; gap:6px; margin-bottom:8px; }

.um-admin-row  { display:flex; align-items:center; justify-content:space-between; background:#f9fafb; border-radius:8px; padding:7px 12px; }

.um-admin-info { display:flex; align-items:center; gap:8px; flex-wrap:wrap; }

.um-admin-name { font-size:13px; font-weight:600; color:#374151; }

.um-admin-nc   { font-size:12px; color:#9ca3af; direction:ltr; }

.um-admin-level-badge { font-size:11px; font-weight:700; padding:2px 8px; border-radius:20px; white-space:nowrap; }

.um-admin-zone-badge  { font-size:12px; padding:2px 9px; border-radius:20px; white-space:nowrap; }

.um-badge-province { background:#dbeafe; color:#1e40af; }

.um-badge-region   { background:#ede9fe; color:#5b21b6; }

.um-add-admin-form { margin-top:8px; display:flex; flex-direction:column; gap:8px; }

/* ── فیلترها و جدول ── */

.um-filters { display:flex; gap:10px; flex-wrap:wrap; }

.um-input   { flex:1; min-width:200px; padding:8px 12px; border:1px solid #d1d5db; border-radius:8px; font-size:14px; }

.um-role-filter { min-width:180px; }

.um-card { background:#fff; border-radius:12px; box-shadow:0 1px 4px rgba(0,0,0,.06); overflow:hidden; }

.um-state { padding:40px; text-align:center; color:#6b7280; display:flex; align-items:center; justify-content:center; gap:10px; }

.um-error { color:#dc2626; }

.um-spinner { width:20px; height:20px; border:3px solid #e5e7eb; border-top-color:#4a90d9; border-radius:50%; animation:spin .8s linear infinite; }

@keyframes spin { to { transform:rotate(360deg) } }

.um-table-wrap { overflow-x:auto; }

.um-table { width:100%; border-collapse:collapse; font-size:14px; }

.um-table th { background:#f8fafc; padding:12px 16px; text-align:right; font-weight:600; color:#374151; border-bottom:1px solid #e5e7eb; }

.um-table td { padding:10px 16px; border-bottom:1px solid #f3f4f6; color:#4b5563; vertical-align:middle; }

.um-table tr:last-child td { border-bottom:none; }

.um-table tr:hover td { background:#f9fafb; }

.um-pagination { display:flex; align-items:center; justify-content:space-between; gap:12px; padding:12px 16px; border-top:1px solid #e5e7eb; background:#fff; flex-wrap:wrap; }

.um-pagination-info { font-size:12px; color:#6b7280; white-space:nowrap; }

.um-pagination-controls { display:flex; align-items:center; gap:5px; direction:ltr; }

.um-page-btn { min-width:34px; height:34px; padding:0 8px; border:1px solid #d1d5db; background:#fff; border-radius:7px; color:#374151; font-size:13px; cursor:pointer; transition:.2s; }

.um-page-btn:hover:not(:disabled) { background:#f3f4f6; border-color:#9ca3af; }

.um-page-btn.active { background:#4a90d9; border-color:#4a90d9; color:#fff; }

.um-page-btn:disabled { opacity:.4; cursor:not-allowed; }

.um-page-size { border:1px solid #d1d5db; background:#fff; border-radius:7px; padding:7px 10px; font-size:12px; color:#374151; outline:none; }

@media (max-width:600px) {
  .um-pagination { justify-content:center; }
  .um-pagination-info { width:100%; text-align:center; }
}

.um-role-chip { display:inline-block; padding:2px 9px; border-radius:20px; font-size:11px; font-weight:600; margin-left:3px; margin-bottom:2px; white-space:nowrap; }

.um-role-superadmin      { background:#fee2e2; color:#991b1b; }

.um-role-admin_headquarter { background:#fef3c7; color:#92400e; }

.um-role-admin_province  { background:#dbeafe; color:#1e40af; }

.um-role-admin_region    { background:#ede9fe; color:#5b21b6; }

.um-role-project_manager { background:#d1fae5; color:#065f46; }

.um-role-security        { background:#f3e8ff; color:#6d28d9; }

.um-role-user            { background:#f3f4f6; color:#6b7280; }

/* ── مودال ── */

.um-overlay { position:fixed; inset:0; background:rgba(0,0,0,.45); display:flex; align-items:center; justify-content:center; z-index:999; padding:16px; }

.um-modal   { background:#fff; border-radius:14px; width:100%; max-width:500px; max-height:90vh; display:flex; flex-direction:column; overflow:hidden; }

.um-modal-header { display:flex; align-items:center; justify-content:space-between; padding:18px 22px 14px; border-bottom:1px solid #e5e7eb; flex-shrink:0; }

.um-modal-title  { font-size:16px; font-weight:700; color:#1a2236; }

.um-close-btn    { background:none; border:none; font-size:18px; cursor:pointer; color:#9ca3af; padding:4px 8px; border-radius:6px; }

.um-close-btn:hover { background:#f3f4f6; color:#374151; }

.um-modal-body   { padding:16px 22px 22px; overflow-y:auto; display:flex; flex-direction:column; gap:4px; }

.um-info-row  { display:flex; gap:8px; font-size:13px; margin-bottom:4px; }

.um-info-label{ color:#9ca3af; min-width:70px; }

.um-section       { border:1px solid #e5e7eb; border-radius:10px; padding:14px 16px; margin-top:12px; }

.um-section-title { font-size:12px; font-weight:700; color:#4a90d9; letter-spacing:.5px; margin-bottom:12px; }

.um-section-actions { margin-top:12px; }

.um-admin-toggle { display:flex; align-items:center; gap:10px; cursor:pointer; font-size:14px; }

.um-admin-toggle input { width:16px; height:16px; cursor:pointer; }

.um-empty-note { font-size:13px; color:#9ca3af; margin-bottom:8px; }

.um-role-row   { display:flex; align-items:center; justify-content:space-between; background:#f9fafb; border-radius:8px; padding:8px 12px; margin-bottom:6px; }

.um-role-info  { display:flex; align-items:center; gap:8px; flex-wrap:wrap; }

.um-role-zone-badge { font-size:12px; font-weight:600; background:#dbeafe; color:#1e40af; padding:2px 9px; border-radius:20px; white-space:nowrap; }

.um-zone-security   { background:#ede9fe; color:#5b21b6; }

.um-role-sys { font-size:13px; color:#374151; }

.um-role-loc { font-size:12px; color:#6b7280; }

.um-add-btn  { margin-top:8px; background:none; border:1px dashed #d1d5db; border-radius:8px; padding:7px 14px; font-size:13px; color:#6b7280; cursor:pointer; width:100%; text-align:center; transition:border-color .2s, color .2s; }

.um-add-btn:hover { border-color:#4a90d9; color:#4a90d9; }

.um-add-form { margin-top:10px; display:flex; flex-direction:column; gap:8px; }

.um-select   { padding:8px 12px; border:1px solid #d1d5db; border-radius:8px; font-size:13px; background:#fff; }

.um-select:disabled { background:#f9fafb; color:#9ca3af; cursor:not-allowed; }

.um-add-form-actions { display:flex; gap:8px; }

.um-btn { padding:6px 14px; border:1px solid #d1d5db; border-radius:8px; background:#fff; font-size:13px; cursor:pointer;  }

.um-btn:hover:not(:disabled) { background:#f3f4f6; }

.um-btn:disabled { opacity:.5; cursor:not-allowed; }

.um-btn-primary { background:#4a90d9; color:#fff; border-color:#4a90d9; }

.um-btn-primary:hover:not(:disabled) { background:#357abd; }

.um-btn-danger  { background:#fee2e2; color:#991b1b; border-color:#fca5a5; }

.um-btn-danger:hover:not(:disabled)  { background:#fecaca; }

.um-btn-ghost   { background:none; border-color:transparent; color:#6b7280; }

.um-btn-ghost:hover:not(:disabled)   { background:#f3f4f6; }

.um-btn-sm  { padding:5px 12px; font-size:12px; }

.um-btn-xs  { padding:3px 8px; font-size:12px; }

.um-error-msg { color:#dc2626; font-size:12px; margin-top:4px; }

.um-zone-codes { display:flex; flex-wrap:wrap; gap:4px; }

.um-zone-code-badge { font-size:11px; padding:2px 8px; border-radius:20px; background:#dbeafe; color:#1e40af; white-space:nowrap; }

.um-zone-code-region { background:#ede9fe; color:#5b21b6; }

.um-no-zone { color:#9ca3af; font-size:13px; }

</style>