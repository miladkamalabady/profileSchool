<template>
  <div class="access-form-wrapper" dir="rtl">
    <div class="access-form-page">

      <!-- ===== Header ===== -->
      <div class="form-header">
        <div class="header-right">سامانه مدیریت درخواست‌های دسترسی وزارت آموزش و پرورش</div>
        <div class="header-left">فرم تعهد دسترسی به داریابی‌های اطلاعاتی (تجهیزات - سامانه)</div>
      </div>

      <!-- ===== شماره و تاریخ نامه (نمایشی) ===== -->
      <div class="form-row-border system-fields-row">
        <div class="form-field-group border-start">
          <span class="field-label">شماره نامه:</span>
          <span class="field-value">{{ form.letterNumber }}</span>
        </div>
        <div class="form-field-group">
          <span class="field-label">تاریخ نامه:</span>
          <span class="field-value">{{ form.letterDate }}</span>
        </div>
      </div>

      <!-- ===== پیش‌متن ===== -->
      <div class="preamble-section text-center">
        <div class="basmala">بسمه تعالی</div>
        <div class="motto">«امنیت یک فرایند است نه یک محصول»</div>
        <p class="preamble-text text-justify">
          با عنایت به اینکه کاربران مهم‌ترین عامل برقراری امنیت و یا بالعکس (عدم امنیت) در شبکه و سیستم‌های اطلاعاتی می‌باشند،
          لذا از شما انتظار می‌رود در راستای اهداف سازمانی خود و در جهت حفظ سرمایه‌های سازمانی کوشا باشید. شایان ذکر است
          امکانات و داریابی‌های اطلاعاتی تحویلی به شما، جزو اموال دولتی می‌باشد و هرگونه استفاده و بهره‌برداری شخصی از آن ممنوع
          و مسئولیت هرگونه سوءاستفاده، سهل‌انگاری و یا قصور در نگهداری از آن، که باعث وارد آمدن خسارت به دستگاه شود،
          متوجه شخص شما می‌باشد.
        </p>
      </div>

      <!-- ===== ردیف ۱: شماره، موضوع، طبقه‌بندی ===== -->
      <div class="form-row-border">
        <!-- <div class="form-cell cell-sm">
          <span class="cell-label">شماره فرم:</span>
          <span class="form-number">{{ form.letterNumber }}</span>
        </div> -->
        <div :class="['form-cell border-start', { 'needs-fill': currentEmptyField === 'subject' }]">
          <span class="cell-label">موضوع فرم:</span>
          <label class="radio-label">
            <input type="radio" v-model="form.subject" value="hardware" /> تجهیزات سخت‌افزاری
          </label>
          <label class="radio-label">
            <input type="radio" v-model="form.subject" value="software" /> سامانه نرم‌افزاری
          </label>
        </div>
        <div :class="['form-cell border-start', { 'needs-fill': currentEmptyField === 'classificationLevel' }]">
          <span class="cell-label">سطح طبقه‌بندی:</span>
          <label class="radio-label">
            <input type="radio" v-model="form.classificationLevel" value="normal" /> عادی
          </label>
          <label class="radio-label">
            <input type="radio" v-model="form.classificationLevel" value="confidential" /> محرمانه
          </label>
          <label class="radio-label">
            <input type="radio" v-model="form.classificationLevel" value="topSecret" /> خیلی‌محرمانه
          </label>
        </div>
      </div>

      <!-- ===== ردیف ۲: حوزه، سطح دسترسی ===== -->
      <div class="form-row-border">
        <div :class="['form-cell border-start', { 'needs-fill': currentEmptyField === 'accessZone' }]">
          <span class="cell-label">حوزه دسترسی:</span>
          <label v-if="allowedRequestZones.includes('headquarter')" class="radio-label"><input type="radio" v-model="form.accessZone" value="headquarter" /> ستاد</label>
          <label v-if="allowedRequestZones.includes('province')" class="radio-label"><input type="radio" v-model="form.accessZone" value="province" /> استان</label>
          <label v-if="allowedRequestZones.includes('region')" class="radio-label"><input type="radio" v-model="form.accessZone" value="region" /> منطقه</label>
        </div>
        <div :class="['form-cell border-start', { 'needs-fill': currentEmptyField === 'accessLevel' }]">
          <span class="cell-label">سطح دسترسی:</span>
          <label class="radio-label"><input type="radio" v-model="form.accessLevel" value="user" /> کاربر سیستم</label>
          <label class="radio-label"><input type="radio" v-model="form.accessLevel" value="admin" /> مدیر سیستم</label>
        </div>
      </div>

      <!-- ===== مشخصات درخواست‌کننده ===== -->
      <div class="section-title">مشخصات درخواست‌کننده</div>
      <div class="form-row-border requester-row">
        <div class="form-field-group border-start">
          <span class="field-label">نام و نام خانوادگی:</span>
          <span class="field-value">{{ requester.fullName }}</span>
        </div>
        <div class="form-field-group border-start">
          <span class="field-label">کد ملی:</span>
          <span class="field-value">{{ requester.nationalCode }}</span>
        </div>
        <div class="form-field-group border-start">
          <span class="field-label">کدپرسنلی:</span>
          <span class="field-value">{{ requester.personnelCode }}</span>
        </div>
        <div class="form-field-group">
          <span class="field-label">شماره همراه:</span>
          <span class="field-value">{{ requester.mobile }}</span>
        </div>
      </div>
      <div class="form-row-border requester-row">
        <div class="form-field-group border-start" >
          <span class="field-label">پست سازمانی:</span>
          <span class="field-value" style="white-space: nowrap;overflow: auto;">{{ requester.position }}</span>
        </div>
        <div class="form-field-group border-start" >
          <span class="field-label">محل اشتغال:</span>
          <span class="field-value" style="white-space: nowrap;overflow: auto;">{{ requester.unitDes }}</span>
        </div>
        <div class="form-field-group border-start">
          <span class="field-label">استان:</span>
          <span class="field-value">{{ requester.provinceName || requester.provinceCode || '—' }}</span>
        </div>
        <div class="form-field-group">
          <span class="field-label">منطقه:</span>
          <span class="field-value">{{ requester.regionName || requester.regionCode || '—' }}</span>
        </div>
      </div>

      <!-- ===== موارد مجاز ایجاد دسترسی ===== -->
      <div class="section-title">موارد مجاز ایجاد دسترسی</div>
      <div class="auth-cases-note">
        (دسترسی مجاز جهت ایجاد دسترسی با نقش مشخص شده توسط مقام مافوق در متن نامه ایجاد می‌گردد.)
      </div>

      <!-- سامانه -->
      <div class="form-row-border system-fields-row">
        <div :class="['form-field-group border-start', { 'needs-fill': currentEmptyField === 'systemCode' }]">
          <label class="field-label">عنوان سامانه:</label>
          <div class="select-wrap">
            <select
              class="field-select"
              v-model="form.systemCode"
              :disabled="loadingSystems || !form.subject"
              @change="onSystemChange"
            >
              <option value="">{{ !form.subject ? 'ابتدا موضوع فرم را انتخاب کنید' : loadingSystems ? 'در حال بارگذاری...' : 'انتخاب کنید' }}</option>
              <option v-for="sys in filteredSystems" :key="sys.code" :value="sys.code">
                {{ sys.name }}
              </option>
            </select>
          </div>
        </div>
        <div :class="['form-field-group', { 'needs-fill': currentEmptyField === 'accessRole' }]">
          <label class="field-label">نقش دسترسی:</label>
          <div class="select-wrap">
            <select
              class="field-select"
              v-model="form.accessRole"
              :disabled="!form.systemCode || loadingRoles"
            >
              <option value="">
                {{ !form.systemCode ? 'ابتدا سامانه را انتخاب کنید' : loadingRoles ? 'در حال بارگذاری...' : 'انتخاب کنید' }}
              </option>
              <option v-for="role in roles" :key="role" :value="role">{{ role }}</option>
            </select>
          </div>
        </div>
      </div>

      <!-- درگاه و نام کاربری -->
      <div class="form-row-border system-fields-row">
        <div class="form-field-group border-start">
          <label class="field-label">درگاه ورود:</label>
          <input type="text" class="field-input" v-model="form.entryGateway" placeholder="آدرس درگاه ورود" />
        </div>
        <div class="form-field-group">
          <label class="field-label">نام کاربری:</label>
          <input type="text" class="field-input" v-model="form.username" placeholder="نام کاربری" />
        </div>
      </div>

      <!-- ===== مستندات پیوست ===== -->
      <div class="section-title">مستندات پیوست درخواست</div>
      <div class="form-row-border attachment-row">
        <div :class="['form-field-group border-start', { 'needs-fill': currentEmptyField === 'automationLetterNumber' }]">
          <label class="field-label">شماره نامه اتوماسیون:</label>
          <input
            type="text"
            class="field-input"
            v-model="form.automationLetterNumber"
            :placeholder="managerIsManual ? 'الزامی است' : 'اختیاری'"
          />
        </div>
        <div :class="['form-field-group', { 'needs-fill': currentEmptyField === 'automationLetterDate' }]">
          <label class="field-label">تاریخ نامه اتوماسیون:</label>
          <date-picker
            v-model="form.automationLetterDate"
            type="date"
            format="jYYYY/jMM/jDD"
            display-format="jYYYY/jMM/jDD"
            locale="fa"
            :editable="false"
            :placeholder="managerIsManual ? 'الزامی است' : 'اختیاری'"
            input-class="field-input automation-date-input"
          />
        </div>
      </div>

      <!-- ===== متن تعهد ===== -->
      <div class="commitment-section">
        <p class="commitment-text">
          جزئیات سطح دسترسی: در صورت نیاز، مشخصات تجهیزات یا سامانه نرم‌افزاری جهت ایجاد دسترسی، می‌بایست بصورت مشروح در شرح ذیل
          به امضا رسیده باشد. همچنین با انتصاب افراد در مشاغل حساس می‌بایست از اخذ نظر حراست صورت پذیرد. لذا ارائه هرگونه
          دسترسی بدون تایید صلاحیت حراستی فاقد وجاهت قانونی بوده و ارائه دهنده دسترسی متخلف محسوب شده و برابر قانون
          با وی رفتار خواهد شد. همچنین ارائه دسترسی به داریابی‌های اطلاعاتی و تجهیزات به نیروهای اداری و یا افراد شرکت‌ها
          به هر دلیلی و به هر نحوی، حتی بصورت موقت در جهت انجام تعمیر، پیرایش، بهروزرسانی و دیگر موارد می‌بایست حتما
          با هماهنگی، استعلام و دریافت مجوز کتبی از حراست صورت پذیرد.
        </p>
      </div>

      <!-- ===== مدیر بالادستی ===== -->
      <div class="section-title">مدیر بالادستی</div>
<div class="form-row-border">

  <div class="form-field-group border-start">

    <span class="field-label">مدیرهای بالادستی:</span>

    <span v-if="loadingManager" class="field-value text-muted">
      در حال دریافت...
    </span>

    <template v-else-if="managerList.length">

      <div
        v-for="(manager, index) in managerList"
        :key="manager.national_code || index"
        class="manager-item"
        :class="{ 'manager-selected': index === 0 }"
        :style="{ cursor: index === 0 ? 'default' : 'pointer' }"
        @click="index !== 0 && selectManager(index)"
      >

        <span class="manager-number">
          {{ index + 1 }}.
        </span>

        <div class="manager-info">

          <div class="manager-name">
            {{ manager.full_name || '—' }}
          </div>

          <div class="manager-position">
            {{ manager.position || '—' }}
          </div>

          <div class="manager-national-code">
            کد ملی: {{ manager.national_code }}
          </div>

        </div>

        <span
          v-if="manager.manual"
          class="manager-manual-badge"
        >
          ثبت دستی
        </span>

        <span
          v-if="index === 0"
          class="manager-current-badge"
        >
          مدیر انتخاب‌شده
        </span>

      </div>

    </template>

    <template v-else-if="managerNotFound">

      <span class="manager-not-found-txt">
        مدیر شناسایی نشد
      </span>

    </template>

  </div>

</div>

<!-- اصلاح مدیر -->
<div class="manager-correction-box">

  <div class="manager-correction-title">
    مدیر نمایش داده‌شده صحیح نیست؟
  </div>

  <div class="manager-correction-description">
    در صورت اشتباه بودن مدیر نمایش داده‌شده، کد ملی مدیر صحیح را وارد کنید.
  </div>

  <span
    v-if="managerNotFoundWarning"
    class="manager-warn-badge"
  >
    ⚠ این کد ملی در سامانه یافت نشد؛ به صورت دستی ثبت شد 
  </span>

  <div class="manager-correction-row">

    <input
      type="text"
      class="field-input manager-nc-input"
      v-model="managerNcInput"
      placeholder="کد ملی مدیر صحیح"
      maxlength="10"
      @input="managerNcError = ''"
      @keyup.enter="confirmManagerNc"
      :disabled="managerLookingUp"
    />

    <button
      type="button"
      class="manager-confirm-btn"
      @click="confirmManagerNc"
      :disabled="
        managerNcInput.trim().length !== 10 ||
        managerLookingUp
      "
    >
      {{ managerLookingUp ? 'در حال بررسی...' : 'تأیید مدیر' }}
    </button>

  </div>

  <span
    v-if="managerNcError"
    class="manager-nc-error-txt"
  >
    {{ managerNcError }}
  </span>

</div>

      <!-- ===== پاورقی ===== -->
      <div class="footer-notes">
        <p>- به منظور ایجاد دسترسی برای بالاترین مقام واحد سازمانی، امضای بالاترین مقام حراست در بخش تأیید کننده لازم می‌باشد.</p>
        <p>- به منظور ایجاد دسترسی برای مسئول حراست، امضای بالاترین مقام مجاز حراست در بخش تأیید کننده لازم می‌باشد.</p>
        <p>- به منظور ایجاد دسترسی برای دیگر کاربران، امضای مسئول حراست در بخش تأیید کننده کافی می‌باشد.</p>
        <!-- <p class="footer-end">«این فرم در دو نسخه با امضاء زنده تهیه و یک نسخه در فناوری و یک نسخه در حراست نگهداری شود.»</p> -->
      </div>

      <!-- ===== دکمه‌ها ===== -->
      <div class="submit-section">
        <button class="back-btn" @click="$router.push({ name: 'accessRequestList' })">
          بازگشت
        </button>
        <button
          class="submit-btn"
          @click="submitForm"
          :disabled="submitting || !isFormValid"
        >
          <span v-if="submitting">در حال ارسال...</span>
          <span v-else>ثبت درخواست</span>
        </button>
      </div>

      <div v-if="resultMessage" :class="['result-msg', resultSuccess ? 'success' : 'error']">
        {{ resultMessage }}
      </div>

    </div>
  </div>
</template>

<script>
import { mapGetters } from 'vuex'
import axios from 'axios'
import DatePicker from 'vue-persian-datetime-picker'
import { apiHerasatUrl } from '@/constants/config'

function todayJalali() {
  const now = new Date()
  const g2j = (gy, gm, gd) => {
    const g_d_no = [31,28+((gy%4===0&&gy%100!==0)||gy%400===0?1:0),31,30,31,30,31,31,30,31,30,31]
    let gy2=gy-1600, gm2=gm-1, gd2=gd-1
    let g_day_no=365*gy2+(~~((gy2+3)/4))-(~~((gy2+99)/100))+(~~((gy2+399)/400))
    for(let i=0;i<gm2;i++) g_day_no+=g_d_no[i]
    g_day_no+=gd2
    let j_day_no=g_day_no-79
    let j_np=~~(j_day_no/12053); j_day_no%=12053
    let jy=979+33*j_np+4*~~(j_day_no/1461)
    j_day_no%=1461
    if(j_day_no>=366){jy+=~~((j_day_no-1)/365);j_day_no=(j_day_no-1)%365}
    let ji; const j_d_no=[31,31,31,31,31,31,30,30,30,30,30,29]
    for(ji=0;ji<11&&j_day_no>=j_d_no[ji];ji++) j_day_no-=j_d_no[ji]
    return [jy, ji+1, j_day_no+1]
  }
  const [y,m,d] = g2j(now.getFullYear(), now.getMonth()+1, now.getDate())
  return `${y}/${String(m).padStart(2,'0')}/${String(d).padStart(2,'0')}`
}

function generateLetterNumber() {
  const now = new Date()
  const seq = String(now.getMonth()+1).padStart(2,'0') + String(now.getDate()).padStart(2,'0') +
              String(now.getHours()).padStart(2,'0')   + String(now.getMinutes()).padStart(2,'0')
  return `${now.getFullYear().toString().slice(2)}/${seq}`
}

function normalizeNationalCode(value) {
  return String(value || '')
    .replace(/[۰-۹]/g, d => '۰۱۲۳۴۵۶۷۸۹'.indexOf(d))
    .replace(/[٠-٩]/g, d => '٠١٢٣٤٥٦٧٨٩'.indexOf(d))
    .replace(/\D/g, '')
}

export default {
  name: 'AccessRequestForm',
  components: { DatePicker },
  data() {
    return {
      form: {
        subject: '',
        classificationLevel: '',
        accessZone: '',
        accessLevel: '',
        systemCode: '',
        systemTitle: '',
        accessRole: '',
        entryGateway: 'my.medu.ir',
        username: '',
        letterNumber: '',
        letterDate: '',
        automationLetterNumber: '',
        automationLetterDate: '',
      },
      systems: [],
      roles: [],
      loadingSystems: false,
      loadingRoles: false,
      managerList: [],
      managerFullName: '',
      managernational_id: '',
      managerPosition: '',
      loadingManager: false,
      managerNotFound: false,
      managerNotFoundWarning: false,
      managerNcInput: '',
      managerNcError: '',
      managerLookingUp: false,
      managerIsManual: false,
      submitting: false,
      resultMessage: '',
      resultSuccess: false,
    }
  },
  computed: {
    ...mapGetters(['currentUser']),
    requester() {
      const u = this.currentUser || {}
      return {
        fullName:      u.fullName      || u.full_name      || u.name   || '',
        nationalCode:  u.nationalCode  || u.national_code  || u.national_id || '',
        personnelCode: u.personnelCode || u.personnel_code              || '',
        position:      u.position      || u.post                        || '',
        orgPositionCode: String(u.orgPositionCode || u.org_position_code || ''),
        isSchoolStaff: !!(u.isSchoolStaff || u.is_school_staff),
        provinceCode:  u.provinceCode  || u.province_code               || '',
        regionCode:    u.regionCode    || u.region_code                 || '',
        allowedZones:  u.allowedRequestZones || u.allowed_request_zones || null,
        provinceName:  u.provinceName  || u.province_name               || '',
        regionName:    u.regionName    || u.region_name                 || '',
        mobile:        u.mobile        || u.Mobile                      || '',
        unitDes:       u.unitDes       || u.unit_des                    || '',
      }
    },
    allowedRequestZones() {
      if (Array.isArray(this.requester.allowedZones)) return this.requester.allowedZones
      const prov = String(this.requester.provinceCode || '')
      const reg = String(this.requester.regionCode || '')
      if (['1000', '0000', '0'].includes(reg) &&
          (prov === reg || !prov || /^0+$/.test(prov))) {
        return ['headquarter', 'province', 'region']
      }
      if (!prov || !/^\d+$/.test(reg)) return []
      if (reg === prov) return ['province', 'region']
      if (prov.length >= 3
        && reg.slice(0, -2) === prov.slice(0, -2)
        && !reg.endsWith('00')) return ['region']
      return []
    },
    canSchoolStaffRequest() {
      return !this.requester.isSchoolStaff ||
        ['13947', '13946', '13948', '1527', '1509'].includes(this.requester.orgPositionCode)
    },
    requesterLocationParts() {
      return [this.requester.provinceName, this.requester.regionName].filter(Boolean)
    },
    requesterServiceLocation() {
      return this.requester.unitDes
    },
    requesterIssuingUnit() {
      return this.requesterLocationParts.join(' - ') || this.requester.unitDes
    },
    filteredSystems() {
      if (!this.form.subject) return this.systems
      return this.systems.filter(s => !s.type || s.type === this.form.subject)
    },
    currentEmptyField() {
      if (!this.form.subject)              return 'subject'
      if (!this.form.classificationLevel)  return 'classificationLevel'
      if (!this.form.accessZone || !this.allowedRequestZones.includes(this.form.accessZone)) return 'accessZone'
      if (!this.form.accessLevel)          return 'accessLevel'
      if (!this.form.systemCode)           return 'systemCode'
      if (!this.form.accessRole)           return 'accessRole'
      if (!this.managerNationalCode)       return 'managerNationalCode'
      if (this.managerIsManual) {
        if (!this.form.automationLetterNumber) return 'automationLetterNumber'
        if (!this.form.automationLetterDate)   return 'automationLetterDate'
      }
      return null
    },
    managerNationalCode() {
      return normalizeNationalCode(this.managernational_id || this.managerNcInput)
    },
    isFormValid() {
      return this.currentEmptyField === null && this.canSchoolStaffRequest
    },
  },
  async mounted() {
    this.form.letterDate   = todayJalali()
    this.form.letterNumber = generateLetterNumber()
    this.loadSystems()
    this.refreshUser()
  },
  watch: {
    // به محض اینکه currentUser از store لود شد، مشخصات و مدیر را دریافت کن
    currentUser: {
      immediate: true,
      handler(val) {
        if (val) {
          if (!this.managerFullName) this.loadManager()
          if (!this.form.username) {
            this.form.username = val.nationalCode || val.national_code || ''
          }
        }
      }
    },
    'form.subject'(newVal, oldVal) {
      if (newVal !== oldVal && this.form.systemCode) {
        const still = this.filteredSystems.find(s => s.code === this.form.systemCode)
        if (!still) {
          this.form.systemCode  = ''
          this.form.systemTitle = ''
          this.form.accessRole  = ''
          this.roles = []
        }
      }
    },
    allowedRequestZones(zones) {
      if (this.form.accessZone && !zones.includes(this.form.accessZone)) {
        this.form.accessZone = ''
        this.form.accessRole = ''
        this.roles = []
      }
    },
    'form.accessZone'(newVal, oldVal) {
      if (newVal !== oldVal && this.form.systemCode) {
        this.form.accessRole = ''
        this.loadRoles()
      }
    },
  },
  methods: {
    
    async refreshUser() {
      const token = this.currentUser?.token
      if (!token) return
      try {
        const res = await axios.get(`${apiHerasatUrl}/User/Me`, {
          headers: { Authorization: `Bearer ${token}` }
        })
        if (res.data?.status) {
          const u = res.data.user
          const updated = {
            ...this.currentUser,
            provinceCode:  u.province_code  || this.currentUser.provinceCode || '',
            regionCode:    u.region_code    || this.currentUser.regionCode   || '',
            provinceName:  u.province_name  || this.currentUser.provinceName || '',
            regionName:    u.region_name    || this.currentUser.regionName   || '',
            unitDes:       u.unit_des       || this.currentUser.unitDes      || '',
            orgPositionCode: u.org_position_code || '',
            isSchoolStaff: !!u.is_school_staff,
            allowedRequestZones: u.allowed_request_zones || [],
          }
          this.$store.commit('setUser', updated)
        }
      } catch { /* اگر خطا بود همان localStorage استفاده می‌شه */ }
    },

    async loadSystems() {
      
      this.loadingSystems = true
      try {
        const res = await axios.get(`${apiHerasatUrl}/System/GetList`)
        if (res.data?.status) this.systems = res.data.data
      } catch {
        this.systems = []
      } finally {
        this.loadingSystems = false
      }
    },

    async onSystemChange() {
      const selected = this.systems.find(s => s.code === this.form.systemCode)
      this.form.systemTitle  = selected?.name || ''
      this.form.entryGateway = selected?.gateway || 'my.medu.ir'
      this.form.accessRole   = ''
      this.roles = []
      if (!this.form.systemCode) return
      this.loadRoles()
    },

    async loadRoles() {
      if (!this.form.systemCode) return
      this.loadingRoles = true
      try {
        const params = { system_code: this.form.systemCode }
        if (this.form.accessZone) params.access_zone = this.form.accessZone
        const token = this.currentUser?.token
        const res = await axios.get(`${apiHerasatUrl}/System/GetRoles`, {
          params,
          headers: token ? { Authorization: `Bearer ${token}` } : {},
        })
        if (res.data?.status) this.roles = res.data.data
      } catch {
        this.roles = []
      } finally {
        this.loadingRoles = false
      }
    },

acceptManualManagerNc(nc) {
  // مدیر یافت نشد، اما کد ملی وارد شده باید پذیرفته شود (فقط با هشدار)
  const manualManager = {
    national_code: nc,
    full_name: '',
    position: '',
    personnel_code: '',
    mobile: '',
    manual: true,
  }

  this.managerList = [
    manualManager,
    ...this.managerList.filter(x => x.national_code !== nc)
  ]

  this.managernational_id = nc
  this.managerFullName    = ''
  this.managerPosition    = ''

  this.managerIsManual        = true
  this.managerNotFound        = false
  this.managerNotFoundWarning = true
},

selectManager(index) {
  const selected = this.managerList[index]
  if (!selected || index === 0) return

  // مدیر انتخاب‌شده را نفر اول لیست قرار می‌دهیم
  this.managerList = [
    selected,
    ...this.managerList.filter((_, i) => i !== index)
  ]

  this.managerFullName    = selected.full_name || ''
  this.managernational_id = selected.national_code || ''
  this.managerPosition    = selected.position || ''

  // چون از لیست رسمی مدیرها انتخاب شده، حالت دستی/هشدار پاک می‌شود
  this.managerIsManual        = !!selected.manual
  this.managerNotFound        = false
  this.managerNotFoundWarning = !!selected.manual

  this.managerNcInput = ''
  this.managerNcError = ''
},

async loadManager() {
  const nc = this.requester.nationalCode

  if (!nc || this.loadingManager) return

  this.loadingManager         = true
  this.managerNotFound        = false
  this.managerNotFoundWarning = false
  this.managerIsManual        = false
  this.managerList            = []

  try {
    const res = await axios.get(`${apiHerasatUrl}/User/GetManager`, {
      params: {
        national_code: nc
      }
    })

    if (
      res.data?.status &&
      Array.isArray(res.data.managers) &&
      res.data.managers.length
    ) {

      // همه مدیرها
      this.managerList = res.data.managers

      // نفر اول برای ثبت درخواست
      const firstManager = this.managerList[0]

      this.managerFullName    = firstManager.full_name || ''
      this.managernational_id = firstManager.national_code || ''
      this.managerPosition    = firstManager.position || ''

    } else {
      this.managerList = []
      this.managerNotFound = true
    }

  } catch (error) {
    this.managerList = []
    this.managerNotFound = true

  } finally {
    this.loadingManager = false
  }
},

async confirmManagerNc() {
  const nc = normalizeNationalCode(this.managerNcInput)

  this.managerNcInput = nc
  this.managerNcError = ''

  if (!nc || nc.length !== 10) {
    this.managerNcError = 'کد ملی مدیر باید ۱۰ رقم باشد'
    return
  }

  this.managerLookingUp = true

  try {

    const res = await axios.get(`${apiHerasatUrl}/User/GetInfo`, {
      params: {
        national_code: nc
      }
    })

    if (res.data?.status && res.data.user) {

      const u = res.data.user

      const correctedManager = {
        national_code: nc,
        full_name: u.full_name || '',
        position: u.position || '',
        personnel_code: u.personnel_code || '',
        mobile: u.mobile || '',
        manual: true, // با این‌که در سامانه پیدا شده، از طریق ورود دستی بوده، نه از API مدیر (GetManager)
      }

      /*
       * مدیر صحیح را نفر اول لیست قرار می‌دهیم
       */
      this.managerList = [
        correctedManager,
        ...this.managerList.filter(
          x => x.national_code !== nc
        )
      ]

      /*
       * مقادیر اصلی فرم
       * برای ثبت درخواست استفاده می‌شوند
       */
      this.managernational_id = nc
      this.managerFullName = correctedManager.full_name
      this.managerPosition = correctedManager.position

      this.managerIsManual = true
      this.managerNotFound = false
      this.managerNotFoundWarning = false

    } else {

      this.acceptManualManagerNc(nc)
      this.managerNcError =
        'مدیری با این کد ملی در سامانه یافت نشد؛ کد ملی به صورت دستی ثبت شد'

    }

  } catch (error) {

    this.acceptManualManagerNc(nc)
    this.managerNcError =
      'مدیری با این کد ملی در سامانه یافت نشد؛ کد ملی به صورت دستی ثبت شد'

  } finally {

    this.managerLookingUp = false

  }
},

    async submitForm() {
      if (!this.canSchoolStaffRequest) {
        this.resultSuccess = false
        this.resultMessage = 'در سطح مدرسه تنها پست‌های سازمانی مدیر مدرسه مجاز به ثبت درخواست هستند.'
        return
      }
      if (!this.isFormValid) return
      this.submitting = true
      this.resultMessage = ''
      try {
        const managerNationalCode = this.managerNationalCode
        const requesterNationalCode = normalizeNationalCode(this.requester.nationalCode)
        const res = await axios.post(`${apiHerasatUrl}/AccessRequest/Submit`, {
          letter_number:            this.form.letterNumber,
          letter_date:              this.form.letterDate,
          automation_letter_number: this.managerIsManual ? this.form.automationLetterNumber : '',
          automation_letter_date:   this.managerIsManual ? this.form.automationLetterDate   : '',
          subject:                  this.form.subject,
          classification_level:     this.form.classificationLevel,
          access_zone:              this.form.accessZone,
          access_level:             this.form.accessLevel,
          system_code:              this.form.systemCode,
          system_title:             this.form.systemTitle,
          access_role:              this.form.accessRole,
          entry_gateway:            this.form.entryGateway,
          username:                 this.form.username,
          requester_national_code:  requesterNationalCode,
          requester_full_name:      this.requester.fullName,
          requester_personnel_code: this.requester.personnelCode,
          requester_position:       this.requester.position,
          requester_province:       this.requester.provinceCode,
          requester_region:         this.requester.regionCode,
          requester_unit_des:       this.requester.unitDes,
          requester_service_location: this.requesterServiceLocation,
          requester_issuing_unit:    this.requesterIssuingUnit,
          service_location:          this.requesterServiceLocation,
          issuing_unit:              this.requesterIssuingUnit,
          requester_mobile:         this.requester.mobile,
          manager_national_code:    managerNationalCode,
          managerNationalCode:      managerNationalCode,
          manager_full_name:        this.managerFullName,
          manager_position:         this.managerPosition,
          manager_is_manual:        this.managerIsManual,
          current_step:             0,
          current_approver_national_code: managerNationalCode,
          currentApproverNationalCode: managerNationalCode,
          current_approver_step:     0,
        })
        if (res.data?.status) {
          this.resultSuccess = true
          this.resultMessage = `درخواست با شماره ${res.data.letter_number} ثبت شد و به کارتابل مدیر بالادستی ارسال گردید.`
          setTimeout(() => this.$router.push({ name: 'accessRequestList' }), 1000)
        } else {
          throw new Error(res.data?.message || 'خطای سرور')
        }
      } catch (e) {
        this.resultSuccess = false
        this.resultMessage = e?.response?.data?.message || 'خطا در ارتباط با سرور. لطفاً مجدداً تلاش نمایید.'
      } finally {
        this.submitting = false
      }
    },
  },
}
</script>

<style scoped>
.access-form-wrapper {
  background: #f5f5f5;
  min-height: 100vh;
  padding: 20px;
  font-family: 'IRANSans', 'Tahoma', sans-serif;
}
.access-form-page {
  background: #fff;
  border: 2px solid #333;
  max-width: 1200px;
  margin: 0 auto;
  font-size: 13px;
  color: #111;
}

/* ===== Header ===== */
.form-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  border-bottom: 2px solid #333;
  padding: 8px 14px;
  background: #f0f0f0;
}
.header-right, .header-left {
  font-weight: bold;
  font-size: 13px;
}

/* ===== پیش‌متن ===== */
.preamble-section {
  padding: 10px 14px;
  border-bottom: 1px solid #555;
  text-align: center;
}
.basmala  { font-size: 14px; font-weight: bold; margin-bottom: 4px; }
.motto    { font-size: 13px; font-weight: bold; margin-bottom: 8px; }
.preamble-text { font-size: 11.5px; text-align: justify; line-height: 1.9; margin: 0; }

/* ===== ردیف‌های فرم ===== */
.form-row-border {
  display: flex;
  border-bottom: 1px solid #555;
  flex-wrap: wrap;
}
.form-cell {
  flex: 1;
  padding: 6px 10px;
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 6px;
  min-width: 0;
}
.form-cell.cell-sm { flex: 0 0 auto; min-width: 110px; }
.form-cell.border-start { border-left: 1px solid #555; }
.cell-label { font-weight: bold; margin-left: 6px; white-space: nowrap; }
.form-number { font-weight: bold; color: #0055a5; }

.radio-label {
  display: flex;
  align-items: center;
  gap: 4px;
  margin: 0 4px;
  cursor: pointer;
  font-size: 12px;
  white-space: nowrap;
}
.radio-label input { margin: 0; cursor: pointer; }

/* ===== عنوان بخش ===== */
.section-title {
  background: #e8e8e8;
  border-bottom: 1px solid #555;
  border-top: 1px solid #555;
  padding: 5px 12px;
  font-weight: bold;
  font-size: 12.5px;
}

/* ===== فیلدها ===== */
.form-field-group {
  flex: 1;
  padding: 7px 10px;
  display: flex;
  align-items: center;
  gap: 8px;
  min-width: 0;
}
.form-field-group.border-start { border-left: 1px solid #555; }

.field-label {
  font-size: 12px;
  font-weight: bold;
  white-space: nowrap;
  margin: 0;
  color: #333;
  flex-shrink: 0;
}
.field-value {
  font-size: 12.5px;
  color: #111;
  flex: 1;
}
.field-value.text-muted { color: #aaa; }

.field-input {
  flex: 1;
  border: none;
  border-bottom: 1px solid #888;
  padding: 3px 4px;
  font-size: 12px;
  font-family: inherit;
  outline: none;
  background: transparent;
  text-align: right;
  direction: rtl;
  min-width: 60px;
}
.field-input:focus { border-bottom-color: #0055a5; }
.automation-date-input {
  width: 100%;
  min-width: 60px;
}
.automation-date-input:focus { border-bottom-color: #0055a5; }

/* ===== select ===== */
.select-wrap { flex: 1; min-width: 0; }
.field-select {
  width: 100%;
  border: none;
  border-bottom: 1px solid #888;
  padding: 3px 4px;
  font-size: 12px;
  font-family: inherit;
  background: transparent;
  direction: rtl;
  outline: none;
  cursor: pointer;
  color: #111;
}
.field-select:focus { border-bottom-color: #0055a5; }
.field-select:disabled { color: #aaa; cursor: default; }

/* ===== یادداشت ===== */
.auth-cases-note {
  font-size: 11px;
  color: #555;
  padding: 4px 14px;
  border-bottom: 1px solid #ddd;
  font-style: italic;
}

/* ===== متن تعهد ===== */
.commitment-section { padding: 10px 14px; border-bottom: 1px solid #555; }
.commitment-text { font-size: 11.5px; text-align: justify; line-height: 1.9; margin: 0; }

/* ===== پاورقی ===== */
.footer-notes { padding: 8px 14px; border-bottom: 1px solid #555; }
.footer-notes p { font-size: 11px; margin: 3px 0; line-height: 1.7; }
.footer-end { font-weight: bold; margin-top: 6px !important; text-align: center; }

/* ===== دکمه‌ها ===== */
.submit-section {
  padding: 14px;
  display: flex;
  justify-content: center;
  gap: 12px;
}
.submit-btn {
  background: #0055a5;
  color: #fff;
  border: none;
  padding: 10px 40px;
  font-size: 14px;
  font-family: inherit;
  border-radius: 4px;
  cursor: pointer;
  transition: background 0.2s;
}
.submit-btn:hover:not(:disabled) { background: #003d7a; }
.submit-btn:disabled { background: #aaa; cursor: not-allowed; }

.back-btn {
  background: #fff;
  color: #555;
  border: 1px solid #bbb;
  padding: 10px 28px;
  font-size: 14px;
  font-family: inherit;
  border-radius: 4px;
  cursor: pointer;
  transition: all 0.2s;
}
.back-btn:hover { background: #f0f0f0; color: #333; }

/* ===== پیام نتیجه ===== */
.result-msg {
  margin: 0 14px 14px;
  padding: 10px 14px;
  border-radius: 4px;
  font-size: 13px;
  text-align: center;
}
.result-msg.success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
.result-msg.error   { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }

/* ===== ورود دستی مدیر ===== */
.manager-not-found-txt { color: #dc2626; font-size: 12px; white-space: nowrap; flex-shrink: 0; }
.manager-nc-input { max-width: 150px; }
.manager-confirm-btn {
  padding: 3px 10px;
  background: #0055a5;
  color: #fff;
  border: none;
  border-radius: 4px;
  font-size: 12px;
  font-family: inherit;
  cursor: pointer;
  white-space: nowrap;
  flex-shrink: 0;
}
.manager-confirm-btn:disabled { background: #aaa; cursor: not-allowed; }
.manager-confirm-btn:hover:not(:disabled) { background: #003d7a; }
.manager-nc-invalid { border-bottom-color: #dc2626 !important; }
.manager-nc-error-txt { color: #dc2626; font-size: 11px; white-space: nowrap; flex-shrink: 0; }
.manager-manual-badge {
  font-size: 10px;
  background: #fef3c7;
  color: #92400e;
  border: 1px solid #fcd34d;
  border-radius: 4px;
  padding: 2px 6px;
  white-space: nowrap;
  flex-shrink: 0;
}
.manager-warn-badge {
  font-size: 11px;
  background: #fff7ed;
  color: #c2410c;
  border: 1px solid #fb923c;
  border-radius: 4px;
  padding: 2px 8px;
  white-space: nowrap;
  flex-shrink: 0;
}

/* ===== هایلایت بخش جاری ===== */
.needs-fill {
  background: #fffbea;
  border-right: 3px solid #f59e0b !important;
  transition: background 0.3s, border 0.3s;
}
.needs-fill .cell-label,
.needs-fill .field-label {
  color: #b45309;
}

@media print {
  .submit-section { display: none; }
  .result-msg { display: none; }
  .access-form-wrapper { background: #fff; padding: 0; }
}
/* =========================
   لیست مدیران
========================= */

.manager-item {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 12px 14px;
  margin-bottom: 8px;
  border: 1px solid #e1e5ea;
  border-radius: 8px;
  background: #fff;
  transition: all 0.2s ease;
}

.manager-item:last-child {
  margin-bottom: 0;
}

.manager-item:hover {
  border-color: #c8ced6;
  background: #fafbfc;
}

/* مدیر انتخاب‌شده */
.manager-item.manager-selected {
  border-color: #198754;
  background: #f1fbf5;
  box-shadow: 0 0 0 1px rgba(25, 135, 84, 0.08);
}

.manager-number {
  min-width: 25px;
  font-weight: 700;
  color: #6c757d;
  text-align: center;
}

.manager-info {
  flex: 1;
  min-width: 0;
}

.manager-name {
  font-size: 14px;
  font-weight: 700;
  color: #212529;
  margin-bottom: 4px;
}

.manager-position {
  font-size: 12px;
  color: #6c757d;
  margin-bottom: 3px;
}

.manager-national-code {
  font-size: 11px;
  color: #8a9199;
  direction: ltr;
  text-align: right;
}

/* برچسب مدیر انتخاب‌شده */
.manager-current-badge {
  flex-shrink: 0;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  padding: 5px 10px;
  border-radius: 20px;
  background: #198754;
  color: #fff;
  font-size: 11px;
  font-weight: 600;
  white-space: nowrap;
}

/* مدیر پیدا نشد */
.manager-not-found-txt {
  color: #dc3545;
  font-size: 13px;
  font-weight: 500;
}

/* =========================
   اصلاح مدیر
========================= */

.manager-correction-box {
  margin-top: 12px;
  padding: 14px;
  border: 1px dashed #cfd4da;
  border-radius: 8px;
  background: #fafafa;
}

.manager-correction-title {
  font-size: 13px;
  font-weight: 700;
  color: #343a40;
  margin-bottom: 5px;
}

.manager-correction-description {
  font-size: 12px;
  color: #6c757d;
  margin-bottom: 10px;
}

.manager-correction-row {
  display: flex;
  align-items: center;
  gap: 8px;
}

.manager-nc-input {
  flex: 1;
  direction: ltr;
  text-align: right;
}

.manager-confirm-btn {
  flex-shrink: 0;
  border: 0;
  border-radius: 6px;
  padding: 9px 16px;
  background: #0d6efd;
  color: #fff;
  font-size: 12px;
  font-weight: 600;
  cursor: pointer;
  transition: background 0.2s ease;
}

.manager-confirm-btn:hover:not(:disabled) {
  background: #0b5ed7;
}

.manager-confirm-btn:disabled {
  opacity: 0.55;
  cursor: not-allowed;
}

.manager-nc-error-txt {
  display: block;
  margin-top: 7px;
  color: #dc3545;
  font-size: 11px;
}
</style>