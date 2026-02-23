<template>
  <!-- ===== خطای مدرسه ===== -->
  <div v-if="pageError" class="school-error">
    <div class="error-box">
      <img src="/assets/img/school-error.svg" class="error-img">
      <h3>مدرسه یافت نشد</h3>
      <p>{{ pageError }}</p>
      <b-button variant="primary" :to="`/school/${schoolInfoData?.schoolId}`">
        بازگشت به صفحه اصلی
      </b-button>
    </div>
  </div>

  <div class="school-page" v-else>
    <!-- بخش هدر -->
    <b-container fluid class="hero-school px-3 px-md-4">
      <div class="hero-content" id="top-section">
        <b-row class="align-items-center mb-2">
          <b-col cols="12" md="6" class="hero-text">
            <h1 class="hero-title">{{ schoolInfoData?.name }}</h1>
            <h4 class="hero-subtitle">مدرسه‌ای برای رشد، خلاقیت و آینده‌ای روشن ✨</h4>
            <p class="hero-desc">ثبت‌نام پایه هفتم آغاز شد</p>
          </b-col>
          <b-col cols="12" md="6" class="hero-image">
            <img :src="schoolInfoData?.coverImage || '/assets/img/logo1.svg'" class="main-image" />
          </b-col>
        </b-row>

        <b-row class="top-info-row mt-2">
          <b-col cols="12" md="3" class="mb-2 mb-md-0">
            <div class="rowbartop reveal-box">
              <img src="/assets/img/school.png" />
              <span class="text-truncate">{{ schoolInfoData?.name }}</span>
            </div>
          </b-col>
          <b-col cols="12" md="3" class="mb-2 mb-md-0">
            <div class="rowbartop reveal-box">
              <img src="/assets/img/phone.png" />
              <span dir="ltr" class="text-truncate">{{ schoolInfoData?.phone }}</span>
            </div>
          </b-col>
          <b-col cols="12" md="6">
            <div class="rowbartop reveal-box">
              <img src="/assets/img/location.png" />
              <span class="text-truncate">{{ schoolInfoData?.address }}</span>
            </div>
          </b-col>
        </b-row>
      </div>

      <div class="scroll-indicator " style="position:absolute;bottom:100px;"  @click="scrollToSection('school-section')">
        <span class="mouse">
          <span class="wheel"></span>
        </span>
        <div class="arrow"></div>
      </div>
    </b-container>

    <!-- بخش پروفایل مدرسه -->
    <b-container id="school-section" class="px-3 px-md-4">
      <div class="h-100" style="min-height: 100vh;">
        <b-row class="top-info-row">
          <b-col cols="12" class="section-header">
            <h2 class="section-title">پروفایل مدرسه</h2>
            <div class="title-underline"></div>
          </b-col>

          <!-- کارت‌های پروفایل - در موبایل ۲ ستونه -->
          <b-col cols="6" md="3" class="mb-3">
            <div class="profile-card reveal-box" role="button" tabindex="0" @click="openProfileModal('schoolInfo')"
              @keyup.enter="openProfileModal('schoolInfo')">
              <div class="icon-wrapper">
                <img src="/assets/img/row21.png" />
              </div>
              <div class="card-hover-effect"></div>
            </div>
          </b-col>

          <b-col cols="6" md="3" class="mb-3">
            <div class="profile-card reveal-box" role="button" tabindex="0"
              @click="openProfileModal('physicalEquipment')" @keyup.enter="openProfileModal('physicalEquipment')">
              <div class="icon-wrapper">
                <img src="/assets/img/row22.png" />
              </div>
              <div class="card-hover-effect"></div>
            </div>
          </b-col>

          <b-col cols="6" md="3" class="mb-3">
            <div class="profile-card reveal-box" role="button" tabindex="0" @click="openProfileModal('smartFacilities')"
              @keyup.enter="openProfileModal('smartFacilities')">
              <div class="icon-wrapper">
                <img src="/assets/img/row23.png" />
              </div>
              <div class="card-hover-effect"></div>
            </div>
          </b-col>

          <b-col cols="6" md="3" class="mb-3">
            <div class="profile-card reveal-box">
              <router-link :to="`/school/${schoolInfoData?.schoolId}/teachers`">
                <div class="icon-wrapper">
                  <img src="/assets/img/row24.png" />
                </div>
                <div class="card-hover-effect"></div>
              </router-link>
            </div>
          </b-col>
        </b-row>

        <!-- چرا مدرسه ما - در موبایل ۲ ستونه -->
        <b-row class="top-info-row mt-2">
          <b-col cols="12" class="text-center">
            <h2 class="section-title">چرا مدرسه ما؟</h2>
          </b-col>

          <b-col cols="6" md="3" class="mb-3">
            <b-card class="text-center rounded h-100">
              <div class="feature-icon mb-2">🎓</div>
              <p class="mb-1 fw-bold">کادر آموزشی مجرب</p>
              <label class="small summary">دبیران با سابقه بالای ۱۵ سال</label>
            </b-card>
          </b-col>

          <b-col cols="6" md="3" class="mb-3">
            <b-card class="text-center rounded h-100">
              <div class="feature-icon mb-2">🏅</div>
              <p class="mb-1 fw-bold">مشاوره تخصصی</p>
              <label class="small summary">رتبه‌های استانی و کشوری</label>
            </b-card>
          </b-col>

          <b-col cols="6" md="3" class="mb-3">
            <b-card class="text-center rounded h-100">
              <div class="feature-icon mb-2">🧠</div>
              <p class="mb-1 fw-bold">مشاوره تخصصی</p>
              <label class="small summary">رتبه‌های استانی و کشوری</label>
            </b-card>
          </b-col>

          <b-col cols="6" md="3" class="mb-3">
            <b-card class="text-center rounded h-100">
              <div class="feature-icon mb-2">🏫</div>
              <p class="mb-1 fw-bold">محیط ایمن</p>
              <label class="small summary">فضای شاد و استاندارد</label>
            </b-card>
          </b-col>
        </b-row>

        <b-modal v-model="showProfileModal" size="xl" :title="activeProfile.title" centered hide-footer
          modal-class="school-profile-modal" body-class="school-profile-modal-body">
          <p class="profile-modal-desc">{{ activeProfile.description }}</p>
          <ul class="profile-detail-list" v-if="activeProfile.items?.length">
            <li v-for="(item, index) in activeProfile.items" :key="`${activeProfile.key}-${index}`">
              <span class="detail-label">{{ item.label }}</span>
              <span class="detail-value">{{ item.value }}</span>
            </li>
          </ul>
        </b-modal>

        <div class="scroll-indicator d-none d-md-flex"  @click="scrollToSection('news-section')">
          <span class="mouse">
            <span class="wheel"></span>
          </span>
          <div class="arrow"></div>
        </div>
      </div>
    </b-container>

    <!-- بخش اخبار -->
    <b-container id="news-section" class="px-3 px-md-4" style="min-height: 100vh;">
      <b-card class="featured-news mb-4">
        <b-col cols="12" class="section-header">
          <h2 class="section-title">اخبار مدرسه</h2>
          <div class="title-underline"></div>
        </b-col>

        <b-carousel controls indicators :interval="115000" img-width="1024" img-height="350"
          style="min-height: 300px; height: auto;" class="mb-4">
          <b-carousel-slide v-for="item in news" :key="item.id" img-blank>
            <b-row class="flex-column flex-md-row">
              <b-col cols="12" md="6" class="mb-3 mb-md-0 text-center">
                <img :src="item.image" class=" featured-img" style="border-radius: 10px; object-fit: cover;">
              </b-col>
              <b-col cols="12" md="6">
                <div class="featured-content text-center text-md-right">
                  <span class="badge badge-warning mb-2">این هفته در مدرسه</span>
                  <h4 class="h5 h4-md">{{ item.title }}</h4>
                  <p class="summary small"> {{ item.summary }} </p>
                  <b-button variant="primary" size="sm" size-md="md"
                    :to="`/school/${schoolInfoData?.schoolId}/news/${item.id}`">
                    مشاهده خبر
                  </b-button>
                </div>
              </b-col>
            </b-row>
          </b-carousel-slide>
        </b-carousel>
      </b-card>

      <div class="scroll-indicator" @click="scrollToSection('masir-section')">
        <span class="mouse">
          <span class="wheel"></span>
        </span>
        <div class="arrow"></div>
      </div>
    </b-container>

    <!-- بخش مسیر رشد -->
    <b-container id="masir-section" class="px-3 px-md-4" style="min-height: 100vh;">
      <div class="section-header mb-0">
        <h2 class="section-title">مسیر رشد دانش‌آموز در مدرسه</h2>
        <div class="title-underline"></div>
      </div>
      <p class="section-subtitle mb-3 mb-md-4">
        ما فقط آموزش نمی‌دهیم؛ آینده می‌سازیم
      </p>

      <div class="timeline">
        <div v-for="(step, index) in stepsRoshd" :key="index" class="timeline-item">
          <div class="timeline-dot">
            <span>{{ index + 1 }}</span>
          </div>
          <div class="timeline-card">
            <div class="icon">
              <i :class="step.icon"></i>
            </div>
            <h3 class="h6 h5-md d-inline me-2">{{ step.title }}</h3>
            <p class="small mb-0 d-inline">{{ step.desc }}</p>
          </div>
        </div>
      </div>

      <div class="scroll-indicator" @click="scrollToSection('footer-section')">
        <span class="mouse">
          <span class="wheel"></span>
        </span>
        <div class="arrow"></div>
      </div>
    </b-container>

    <!-- بخش نقشه و گالری -->
    <b-container id="location-section" class="px-3 px-md-4" style="min-height: 80vh;">
      <b-row class="featured-news">
        <b-col cols="12" class="section-header">
          <h2 class="section-title">موقعیت مدرسه روی نقشه</h2>
          <div class="title-underline"></div>
        </b-col>

        <!-- در موبایل: نقشه اول، سپس کارت‌ها -->
        <b-col cols="12" md="8" class="mb-3 mb-md-4 order-1 order-md-1">
          <iframe class="school-map w-100" style="height: 100%; height-md: 400px;" :src="mapEmbedUrl" loading="lazy"
            referrerpolicy="no-referrer-when-downgrade"></iframe>
        </b-col>

        <b-col cols="12" md="4" class="order-2 order-md-2">
          <b-card class="cardmap mb-3">
            <p class="small mb-2 text-dark fw-bold">اطلاعات عمومی</p>
            <ul class="profile-detail-list mobile-list">
              <li class="p-0 mb-2" v-for="(item, index) in schoolInfoItems['publicData']" :key="`${item.key}-${index}`">
                <span class="detail-label small">{{ item.label }}:</span>
                <span class="detail-value small">{{ item.value }}</span>
              </li>
            </ul>
          </b-card>

          <b-card class="cardmap mb-3">
            <p class="small mb-2 text-dark fw-bold">اطلاعات جغرافیایی</p>
            <ul class="profile-detail-list mobile-list">
              <li class="p-0 mb-2"
                v-for="(item, index) in schoolInfoItems['publicData1'].filter(x => x.label != 'آدرس')"
                :key="`${item.key}-${index}`">
                <span class="detail-label small">{{ item.label }}:</span>
                <span class="detail-value small">{{ item.value }}</span>
              </li>
            </ul>
            <ul class="profile-detail-list1 mt-2">
              <li class="p-0" v-for="(item, index) in schoolInfoItems['publicData1'].filter(x => x.label == 'آدرس')"
                :key="`${item.key}-${index}`">
                <span class="detail-label small">{{ item.label }}:</span>
                <span class="detail-value small">{{ item.value }}</span>
              </li>
            </ul>
          </b-card>

          <b-card class="cardmap">
            <b-carousel v-if="images && images.length" controls indicators background="#ababab" :interval="3000"
              img-width="1024" img-height="180" class="mb-4">
              <b-carousel-slide v-for="(img, i) in images" :key="i" :img-src="img"
                style="height:150px; height-md:200px">
              </b-carousel-slide>
            </b-carousel>
          </b-card>
        </b-col>
      </b-row>

      <div class="scroll-indicator mb-4" @click="scrollToSection('top-section')">
        <span class="mouse">
          <span class="wheel"></span>
        </span>
        <div class="arrow up-arrow"></div>
      </div>
    </b-container>

    <!-- بخش آمار -->
    <section class="school-stats" ref="statsSection" id="footer-section">
      <b-container>
        <b-row class="stats-row">
          <b-col cols="6" md="3" class="stat-item">
            <img src="/assets/img/bottom1.png" class="stat-icon">
            <div class="stat-number">{{ counters.students }}</div>
            <div class="stat-title">تعداد دانش آموزان</div>
          </b-col>

          <b-col cols="6" md="3" class="stat-item">
            <img src="/assets/img/bottom2.png" class="stat-icon">
            <div class="stat-number">{{ counters.classes }}</div>
            <div class="stat-title">تعداد کلاس ها</div>
          </b-col>

          <b-col cols="6" md="3" class="stat-item">
            <img src="/assets/img/bottom3.png" class="stat-icon">
            <div class="stat-number">{{ counters.teacherCount }}</div>
            <div class="stat-title">تعداد پرسنل مدرسه</div>
          </b-col>

          <b-col cols="6" md="3" class="stat-item">
            <img src="/assets/img/bottom4.png" class="stat-icon">
            <div class="stat-number">{{ counters.parents }}</div>
            <div class="stat-title">تعداد انجمن اولیا</div>
          </b-col>
        </b-row>
      </b-container>
    </section>
  </div>
</template>

<script>
import { schoolInfoData as defaultSchoolInfoData, SCHOOL_INFO_STORAGE_KEY } from "../../data/dataConst";

export default {
  data() {
    return {
      stepsRoshd: [
        {
          title: "ورود و آشنایی",
          desc: "سنجش اولیه و آشنایی با روحیات و سطح علمی دانش‌آموز",
          icon: "bi-door-open"
        },
        {
          title: "کشف استعداد",
          desc: "شناسایی علایق و توانایی‌ها توسط مشاوران مدرسه",
          icon: "bi-lightbulb"
        },
        {
          title: "تقویت آموزشی",
          desc: "برنامه آموزشی هدفمند و کلاس‌های مکمل",
          icon: "bi-book"
        },
        {
          title: "فعالیت و مسابقات",
          desc: "حضور در جشنواره‌ها، مسابقات علمی و فرهنگی",
          icon: "bi-trophy"
        },
        {
          title: "هدایت تحصیلی",
          desc: "مشاوره انتخاب رشته و برنامه آینده",
          icon: "bi-compass"
        },
        {
          title: "موفقیت",
          desc: "ورود به مدارس برتر و کسب رتبه‌های علمی",
          icon: "bi-star"
        }
      ],
      schoolInfoData: {
        ...defaultSchoolInfoData
      },
      featured: null,
      images: null,
      news: [],
      pageError: null,
      loading: true,
      showProfileModal: false,
      mapLat: 33.5303,
      mapLng: 52.21863,
      activeProfile: {
        key: '',
        title: '',
        description: '',
        items: []
      },
      schoolInfoFields: {
        schoolInfo: [
          { key: 'spaceCode', label: 'کد فضا' },
          { key: 'province', label: 'استان' },
          { key: 'county', label: 'شهرستان' },
          { key: 'city', label: 'شهر' },
          { key: 'village', label: 'روستا' },
          { key: 'educationDistrict', label: 'منطقه آموزشی' },
          { key: 'settlementType', label: 'نوع محل استقرار' },
          { key: 'landArea', label: 'مساحت عرصه' },
          { key: 'address', label: 'آدرس' },
          { key: 'postalCode', label: 'کدپستی' },
          { key: 'phone', label: 'تلفن' },
          { key: 'operationYear', label: 'سال بهره برداری' },
          { key: 'buildingCount', label: 'تعداد ساختمان' },
          { key: 'physicalClassCount', label: 'تعداد کلاس فیزیکی' },
          { key: 'infrastructureArea', label: 'زیربنا' },
          { key: 'floorCount', label: 'تعداد طبقه' },
          { key: 'classArea', label: 'مساحت کلاس' },
          { key: 'schoolId', label: 'کد مدرسه (واحد سازمانی)' },
          { key: 'administrationType', label: 'نوع اداره' },
          { key: 'studentCount', label: 'تعداد دانش آموز' },
          { key: 'accountTitle', label: 'شماره حساب' }
        ],
        publicData: [
          { key: 'administrationType', label: 'نوع اداره' },
          { key: 'schoolId', label: 'کد مدرسه' },
          { key: 'operationYear', label: 'سال بهره‌برداری' },
          { key: 'physicalClassCount', label: 'تعداد کلاس فیزیکی' },
          { key: 'phone', label: 'تلفن' },
          { key: 'floorCount', label: 'تعداد طبقات' },
        ],
        publicData1: [
          { key: 'educationDistrict', label: 'منطقه آموزشی' },
          { key: 'province', label: 'استان' },
          { key: 'city', label: 'شهر' },
          { key: 'postalCode', label: 'کدپستی' },
          { key: 'address', label: 'آدرس' },
        ],
        physicalEquipment: [
          { key: 'coolingSystem', label: 'سیستم سرمایشی' },
          { key: 'heatingSystem', label: 'سیستم گرمایشی' },
          { key: 'greenSpaceArea', label: 'مساحت فضای سبز' },
          { key: 'administrativeArea', label: 'زیربنای اداری' },
          { key: 'laboratoryArea', label: 'زیربنای آزمایشگاه' },
          { key: 'workshopArea', label: 'زیربنای کارگاه' },
          { key: 'computerSiteArea', label: 'زیربنای سایت رایانه' },
          { key: 'libraryArea', label: 'زیربنای کتابخانه' },
          { key: 'prayerArea', label: 'زیربنای نمازخانه' },
          { key: 'multiPurposeHallArea', label: 'زیربنای سالن چندمنظوره' },
          { key: 'healthRoomArea', label: 'زیربنای اتاق بهداشت' },
          { key: 'warehouseArea', label: 'زیربنای انبار' },
          { key: 'buffetArea', label: 'زیربنای بوفه' },
          { key: 'pantryArea', label: 'زیربنای آبدارخانه' },
          { key: 'restroomArea', label: 'زیربنای توالت و دستشویی' },
          { key: 'engineRoomArea', label: 'زیربنای موتورخانه' },
          { key: 'janitorArea', label: 'زیربنای سرایداری' },
          { key: 'audioVisualArea', label: 'زیربنای سمعی بصری' },
          { key: 'assemblyHallArea', label: 'زیربنای سالن اجتماعات' },
          { key: 'counselingRoomArea', label: 'زیربنای اتاق مشاوره' },
          { key: 'coveredParkingArea', label: 'زیربنای پارکینگ مسقف' },
        ],
        smartFacilities: [
          { key: 'smartClassCount', label: 'کلاس هوشمند' },
          { key: 'internetStatus', label: 'اینترنت مدرسه' },
          { key: 'smartBoardStatus', label: 'تخته هوشمند' },
          { key: 'onlineEducationStatus', label: 'سامانه آموزش آنلاین' }
        ]
      },
      profileDetails: {
        schoolInfo: {
          key: 'schoolInfo',
          title: 'اطلاعات مدرسه',
          description: 'جزئیات کامل اطلاعات ثبتی، فضاها و زیرساخت‌های مدرسه',
          items: []
        },
        physicalEquipment: {
          key: 'physicalEquipment',
          title: 'وضعیت تجهیزات فیزیکی',
          description: 'چکیده‌ای از امکانات فیزیکی و پشتیبانی مدرسه'
        },
        smartFacilities: {
          key: 'smartFacilities',
          title: 'امکانات فناورانه و هوشمند',
          description: 'وضعیت زیرساخت فناوری برای آموزش هوشمند',
        }
      },
      counters: {
        students: 0,
        classes: 0,
        staff: 0,
        parents: 0
      },
      statsTarget: {
        students: 420,
        classes: 18,
        teacherCount: 32,
        parents: 12
      },
      statsStarted: false
    }
  },

  created() {
    if (this.$route.params.schoolId)
      this.schoolInfoData.schoolId = this.$route.params.schoolId;
    if (!this.schoolInfoData?.schoolId) {
      this.pageError = "کد مدرسه مشخص نشده است";
      return;
    }
    this.loadData();
  },

  mounted() {
    this.setupScrollObserver();
  },

  computed: {
    mapEmbedUrl() {
      return `https://maps.google.com/maps?q=${this.mapLat},${this.mapLng}&z=15&output=embed`;
    },
    schoolInfoItems() {
      const categoryEntries = Object.entries(this.schoolInfoFields);
      return categoryEntries.reduce((accumulator, [categoryKey, fields]) => {
        accumulator[categoryKey] = fields.map(field => ({
          label: field.label,
          value: this.schoolInfoData[field.key] || '-'
        }));
        return accumulator;
      }, {});
    }
  },

  methods: {
    setupScrollObserver() {
      this.$nextTick(() => {
        const boxes = document.querySelectorAll('.reveal-box');
        const observer = new IntersectionObserver((entries) => {
          entries.forEach((entry, index) => {
            if (entry.isIntersecting) {
              setTimeout(() => {
                entry.target.classList.add('show-box');
              }, index * 150); // کاهش تاخیر برای موبایل
              observer.unobserve(entry.target);
            }
          });
        }, { threshold: 0.15 }); // کاهش آستانه برای موبایل

        boxes.forEach(box => observer.observe(box));
      });
    },

    initStatsObserver() {
      const section = this.$refs.statsSection;
      if (!section) return;

      const observer = new IntersectionObserver(entries => {
        entries.forEach(entry => {
          if (entry.isIntersecting && !this.statsStarted) {
            this.statsStarted = true;
            this.startCounters();
          }
        });
      }, { threshold: 0.2 }); // کاهش آستانه برای موبایل

      observer.observe(section);
    },

    startCounters() {
      const duration = 1800;
      Object.keys(this.statsTarget).forEach(key => {
        let start = 0;
        const end = this.statsTarget[key];
        const stepTime = Math.max(Math.floor(duration / end), 10);

        const timer = setInterval(() => {
          start += 1;
          this.$set(this.counters, key, start);
          if (start >= end) {
            clearInterval(timer);
          }
        }, stepTime);
      });
    },

    scrollToSection(key) {
      const el = document.getElementById(key);
      if (!el) return;

      window.scrollTo({
        top: el.offsetTop - 60, // افزایش فاصله برای موبایل
        behavior: "smooth"
      });
    },

    openProfileModal(key) {
      const selectedProfile = this.profileDetails[key];
      if (!selectedProfile) return;
      const profileItems = this.schoolInfoItems[key] || [];

      this.activeProfile = {
        ...selectedProfile,
        items: [...profileItems]
      };
      this.showProfileModal = true;
    },

    async loadData() {
      this.loading = true;
      try {
        const schoolExists = true;

        if (!schoolExists) {
          this.pageError = "مدرسه‌ای با این کد در سامانه ثبت نشده است";
          return;
        }

        this.featured = {
          id: 1,
          title: "برگزاری جشن دهه فجر",
          summary: "مراسم با حضور دانش‌آموزان و اولیا برگزار شد.",
          image: "/assets/img/im4.png"
        };

        this.images = [
          "/assets/img/im1.png",
          "/assets/img/im2.png",
          "/assets/img/im3.png"
        ];

        const storedSchoolInfo = localStorage.getItem(SCHOOL_INFO_STORAGE_KEY);
        if (storedSchoolInfo) {
          try {
            this.schoolInfoData = {
              ...defaultSchoolInfoData,
              ...JSON.parse(storedSchoolInfo)
            };
          } catch (error) {
            this.schoolInfoData = {
              ...defaultSchoolInfoData
            };
          }
        }

        this.statsTarget.students = Number(this.schoolInfoData.studentCount) || 0;
        this.statsTarget.classes = Number(this.schoolInfoData.physicalClassCount) || 0;
        this.statsTarget.teacherCount = Number(this.schoolInfoData.teacherCount) || 0;
        this.statsTarget.parents = Number(this.schoolInfoData.parents) || 0;
        this.mapLat = Number(this.schoolInfoData.latitude) || this.mapLat;
        this.mapLng = Number(this.schoolInfoData.longitude) || this.mapLng;

        this.news = [
          { id: 1, title: "مسابقات 1", summary: "دانش‌آموزان مقام دوم منطقه را کسب کردند", date: "1404/11/02", image: "/assets/img/im1.png" },
          { id: 2, title: "مسابقات 2", summary: "دانش‌آموزان مقام دوم منطقه را کسب کردند", date: "1404/11/02", image: "/assets/img/im2.png" },
          { id: 3, title: "مسابقات 3", summary: "دانش‌آموزان مقام دوم منطقه را کسب کردند", date: "1404/11/02", image: "/assets/img/im3.png" }
        ];

        document.title = this.schoolInfoData?.name + ' | سامانه مدارس';

      } catch (e) {
        this.pageError = "خطا در ارتباط با سرور";
      } finally {
        this.loading = false;
        this.$nextTick(() => {
          this.setupScrollObserver();
          this.initStatsObserver();
        });
      }
    }
  }
}
</script>

<style scoped lang="scss">
// متغیرهای ریسپانسیو
$mobile-breakpoint: 768px;

.school-page {
  min-height: 100vh;
  display: flex;
  flex-direction: column;
  overflow-x: hidden;
}

// ===== هدر =====
.hero-school {
  position: relative;
  display: flex;
  align-items: center;
  background: linear-gradient(135deg, #eaf3ff, #ffffff);
  padding: 60px 15px 30px;
  border-radius: 0 0 18px 18px;
  min-height: 100vh;
  height: auto;

  @media (max-width: $mobile-breakpoint) {
    padding: 80px 15px 40px;
    min-height: auto;
  }
}

.hero-content {
  width: 100%;
  margin-top: 0;

  @media (min-width: $mobile-breakpoint) {
    margin-top: -20vh;
  }
}

.hero-text {
  text-align: right;

  @media (max-width: $mobile-breakpoint) {
    text-align: center;
    margin-bottom: 20px;
  }
}

.hero-title {
  font-size: 42px;
  font-weight: 800;
  color: #1f3c88;
  margin-bottom: 15px;
  opacity: 0;
  transform: translateY(40px);
  animation: fadeUp 0.9s ease forwards;

  @media (max-width: $mobile-breakpoint) {
    font-size: 28px;
    margin-bottom: 10px;
  }
}

.hero-subtitle {
  font-size: 22px;
  color: #2671BF;
  margin-bottom: 15px;
  opacity: 0;
  transform: translateY(40px);
  animation: fadeUp 0.9s ease forwards;
  animation-delay: .3s;

  @media (max-width: $mobile-breakpoint) {
    font-size: 16px;
    margin-bottom: 10px;
  }
}

.hero-desc {
  font-size: 16px;
  color: #444;
  opacity: 0;
  transform: translateY(40px);
  animation: fadeUp 0.9s ease forwards;
  animation-delay: .6s;

  @media (max-width: $mobile-breakpoint) {
    font-size: 14px;
  }
}

.hero-image {
  text-align: center;

  .main-image {
    width: 100%;
    max-height: 380px;
    object-fit: contain;
    filter: drop-shadow(0 18px 30px rgba(0, 0, 0, 0.2));
    opacity: 0;
    transform: translateX(60px);
    animation: fadeImage 1.2s ease forwards;
    animation-delay: .5s;

    @media (max-width: $mobile-breakpoint) {
      max-height: 200px;
    }
  }
}

// ===== کارت‌های بالای صفحه =====
.rowbartop {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  background: #2671BF;
  color: white;
  padding: 12px 8px;
  border-radius: 10px;
  transition: 0.25s;
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);

  img {
    width: 24px;
    height: 24px;
    background-color: #fff;
    padding: 5px;
    border-radius: 10px;
  }

  @media (max-width: $mobile-breakpoint) {
    padding: 10px 6px;

    img {
      width: 20px;
      height: 20px;
      padding: 3px;
      background: #fff;
    }

    span {
      font-size: 13px;
    }
  }
}

// ===== بخش‌های اصلی =====
.section-header {
  margin-bottom: 20px;
  text-align: center;

  @media (max-width: $mobile-breakpoint) {
    margin-bottom: 15px;
  }
}

.section-title {
  color: #FE8660;
  font-size: 28px;
  font-weight: 700;
  margin-bottom: 10px;
  display: inline-block;
  position: relative;

  @media (max-width: $mobile-breakpoint) {
    font-size: 22px;
    margin-bottom: 8px;
  }
}

.title-underline {
  width: 60px;
  height: 3px;
  background: linear-gradient(90deg, #FE8660, #FFB347);
  margin: 0 auto;
  border-radius: 2px;
  position: relative;

  &::before,
  &::after {
    content: '';
    position: absolute;
    width: 5px;
    height: 5px;
    border-radius: 50%;
    background: #FE8660;
    top: -1px;

    @media (max-width: $mobile-breakpoint) {
      width: 4px;
      height: 4px;
    }
  }
}

// ===== کارت‌های پروفایل =====
.profile-card {
  transition: all 0.3s ease;
  height: 100%;
  padding: 15% 10%;
  cursor: pointer;

  @media (max-width: $mobile-breakpoint) {
    padding: 10%;
  }

  &:hover {
    transform: translateY(-5px);

    .icon-wrapper {
      transform: scale(0.85);
    }
  }
}

.icon-wrapper {
  transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);

  img {
    width: 100%;
    margin: 0 auto;
    transition: all 0.3s ease;

  }
}

// ===== کارت‌های ویژگی‌ها =====
.feature-icon {
  font-size: 32px;

  @media (max-width: $mobile-breakpoint) {
    font-size: 24px;
  }
}

.b-card {
  @media (max-width: $mobile-breakpoint) {
    padding: 10px;

    p {
      font-size: 13px;
      margin-bottom: 5px;
    }
  }
}

// ===== لیست جزئیات =====
.profile-detail-list {
  margin: 0;
  padding: 0;
  list-style: none;
display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 10px 16px;
  &.mobile-list {
    @media (max-width: $mobile-breakpoint) {
      display: block;

      li {
        flex-direction: row;
        justify-content: space-between;
        padding: 5px 0;
      }
    }
  }

  li {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    padding: 8px 0;
    border-bottom: 1px dashed #d7dce2;

    @media (max-width: $mobile-breakpoint) {
      padding: 6px 0;
      gap: 8px;
    }
  }
}

.detail-label {
  font-weight: 600;
  color: #2e3d4f;
  font-size: 14px;

  @media (max-width: $mobile-breakpoint) {
    font-size: 12px;
  }
}

.detail-value {
  color: #2671BF;
  font-weight: 500;
  text-align: left;
  direction: rtl;
  word-break: break-word;
  max-width: 58%;
  font-size: 14px;

  @media (max-width: $mobile-breakpoint) {
    font-size: 12px;
    max-width: 55%;
  }
}

// ===== کارت‌های نقشه =====
.cardmap {
  background-color: #EAEFEC;
  margin-bottom: 10px;
  border-radius: 10px;

  @media (max-width: $mobile-breakpoint) {
    margin: 0 0 10px 0;

    .small {
      font-size: 12px;
    }
  }
}

// ===== بخش خبر ویژه =====
.featured-news {
  background: linear-gradient(90deg, #00C2E1, #0171F1);
  border-radius: 15px;
  padding: 15px;
  color: #fff;
.featured-img {
  width: 100%;
      max-height: 250px;
    }
  @media (max-width: $mobile-breakpoint) {
    padding: 12px;

    .featured-img {
      width: 70%;
      max-height: 150px;
    }
  }
}

// ===== تایملاین =====
.timeline {
  position: relative;
  max-width: 900px;
  margin: 0 auto;

  &::before {
    content: "";
    position: absolute;
    right: 50%;
    top: 0;
    width: 3px;
    height: 100%;
    background: #e0e6ed;
    transform: translateX(50%);

    @media (max-width: $mobile-breakpoint) {
      right: 15px;
      width: 2px;
    }
  }
}

.timeline-item {
  display: flex;
  align-items: center;
  margin-bottom: 15px;
  position: relative;

  &:nth-child(odd) {
    flex-direction: row-reverse;

    @media (max-width: $mobile-breakpoint) {
      flex-direction: row;
    }
  }

  @media (max-width: $mobile-breakpoint) {
    margin-bottom: 20px;
  }
}

.timeline-dot {
  width: 50px;
  height: 50px;
  border-radius: 50%;
  background: #2e7d32;
  color: #fff;
  display: flex;
  align-items: center;
  justify-content: center;
  font-weight: bold;
  font-size: 18px;
  z-index: 2;
  box-shadow: 0 4px 10px rgba(0, 0, 0, .15);

  @media (max-width: $mobile-breakpoint) {
    width: 40px;
    height: 40px;
    font-size: 16px;
    margin-left: 10px;
    flex-shrink: 0;
  }
}

.timeline-card {
  width: 42%;
  background: #fff;
  padding: 12px 15px;
  border-radius: 12px;
  box-shadow: 0 4px 15px rgba(0, 0, 0, .08);
  margin: 0 15px;
  transition: .3s;

  @media (max-width: $mobile-breakpoint) {
    width: calc(100% - 60px);
    margin: 0;
    padding: 10px 12px;
  }

  &:hover {
    transform: translateY(-3px);
  }

  h3 {
    font-size: 16px;
    margin: 0 5px 0 0;
    color: #1f2d3d;
    display: inline;

    @media (max-width: $mobile-breakpoint) {
      font-size: 14px;
    }
  }

  p {
    color: #6b7b8c;
    line-height: 1.6;
    font-size: 13px;
    display: inline;

    @media (max-width: $mobile-breakpoint) {
      font-size: 12px;
    }
  }
}

.icon {
  font-size: 16px;
  display: inline;
  color: #2e7d32;
  margin-left: 5px;

  i {
    font-size: 16px;
  }
}

// ===== آمار =====
.school-stats {
  background: linear-gradient(90deg, #00C2E1, #0171F1);
  color: white;
  padding: 15px 0;
  margin-top: 30px;

  @media (max-width: $mobile-breakpoint) {
    padding: 10px 0;
  }
}

.stat-item {
  position: relative;
  padding: 15px 5px;

  @media (max-width: $mobile-breakpoint) {
    padding: 10px 5px;
  }

  &:not(:last-child)::after {
    content: '';
    position: absolute;
    top: 20%;
    left: 0;
    width: 1px;
    height: 60%;
    background: rgba(255, 255, 255, .35);

    @media (max-width: $mobile-breakpoint) {
      display: none;
    }
  }
}

.stat-icon {
  width: 45px;
  margin-bottom: 10px;
  opacity: .95;

  @media (max-width: $mobile-breakpoint) {
    width: 35px;
  }
}

.stat-number {
  font-size: 28px;
  font-weight: 800;
  margin-bottom: 4px;

  @media (max-width: $mobile-breakpoint) {
    font-size: 22px;
  }
}

.stat-title {
  font-size: 14px;
  opacity: .95;

  @media (max-width: $mobile-breakpoint) {
    font-size: 12px;
  }
}

// ===== اسکرول ایندیکیتور =====
.scroll-indicator {
  position: relative;
  bottom: 0;
  left: 50%;
  transform: translateX(-50%);
  cursor: pointer;
  display: flex;
  flex-direction: column;
  align-items: center;
  z-index: 5;
  margin-top: 20px;
  padding-bottom: 15px;

  @media (max-width: $mobile-breakpoint) {
    margin-top: 30px;display:none;

    &.d-none {
      display: flex !important; // نمایش در موبایل حتی اگر d-none داشته باشد
    }
  }
}

.mouse {
  width: 24px;
  height: 40px;
  border: 2px solid #2671BF;
  border-radius: 16px;
  display: flex;
  justify-content: center;
  align-items: flex-start;
  padding-top: 5px;

  @media (max-width: $mobile-breakpoint) {
    width: 22px;
    height: 36px;
  }
}

.wheel {
  width: 3px;
  height: 7px;
  background: #2671BF;
  border-radius: 2px;
  animation: wheelMove 1.6s infinite;
}

.arrow {
  margin-top: 6px;
  width: 12px;
  height: 12px;
  border-right: 2.5px solid #2671BF;
  border-bottom: 2.5px solid #2671BF;
  transform: rotate(45deg);
  animation: arrowBounce 1.6s infinite;

  &.up-arrow {
    transform: rotate(225deg) !important;
  }

  @media (max-width: $mobile-breakpoint) {
    width: 10px;
    height: 10px;
    border-width: 2px;
  }
}
// ===== انیمیشن‌ها =====
@keyframes fadeUp {
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

@keyframes fadeImage {
  to {
    opacity: 1;
    transform: translateX(0);
  }
}

@keyframes wheelMove {
  0% {
    opacity: 0;
    transform: translateY(0);
  }

  40% {
    opacity: 1;
  }

  80% {
    transform: translateY(10px);
    opacity: 0;
  }

  100% {
    opacity: 0;
  }
}

@keyframes arrowBounce {

  0%,
  100% {
    transform: rotate(45deg) translateY(0);
  }

  50% {
    transform: rotate(45deg) translateY(4px);
  }
}

@keyframes schoolBox {
  0% {
    opacity: 0;
    transform: translateY(40px) scale(.9);
  }

  60% {
    opacity: 1;
    transform: translateY(-5px) scale(1.02);
  }

  100% {
    opacity: 1;
    transform: translateY(0) scale(1);
  }
}

// ===== کلاس‌های کمکی =====
.reveal-box {
  opacity: 0;
  transform: translateY(40px) scale(.95);

  &.show-box {
    animation: schoolBox 0.6s cubic-bezier(.18, .89, .32, 1.28) forwards;
  }
}

// ===== خطا =====
.school-error {
  min-height: 100vh;
  display: flex;
  justify-content: center;
  align-items: center;
  background: #f4f7fb;
  padding: 20px;
}

.error-box {
  background: white;
  padding: 30px 20px;
  border-radius: 18px;
  text-align: center;
  box-shadow: 0 10px 35px rgba(0, 0, 0, .12);

  @media (max-width: $mobile-breakpoint) {
    padding: 25px 15px;
    width: 100%;
  }
}

.error-img {
  width: 100px;
  margin-bottom: 15px;

  @media (max-width: $mobile-breakpoint) {
    width: 80px;
  }
}

// ===== مودال =====
:deep(.school-profile-modal) {
  .modal-dialog {
    @media (max-width: $mobile-breakpoint) {
      margin: 10px;
      max-width: calc(100vw - 20px);
    }
  }

  .modal-body {
    @media (max-width: $mobile-breakpoint) {
      padding: 15px;
      max-height: 70vh;
      overflow-y: auto;
    }
  }
}

// ===== راست‌چین کردن تلفن =====
[dir="ltr"] {
  direction: ltr;
  display: inline-block;
}
</style>
<style lang="scss">
$mobile-breakpoint: 768px;
.carousel-caption{
@media (max-width: $mobile-breakpoint) {
    position: relative !important;
    right: 0 !important;
    left: 0 !important;
  }
.carousel-item .img-fluid{display: none !important;}
}
</style>