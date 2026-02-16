<template>

  <!-- ===== خطای مدرسه ===== -->
  <div v-if="pageError" class="school-error">

    <div class="error-box">
      <img src="/assets/img/school-error.svg" class="error-img">

      <h3>مدرسه یافت نشد</h3>
{{ schoolInfoData }}
      <p>{{ pageError }}</p>
      <b-button variant="primary" :to="`/school/${schoolInfoData?.schoolId}`">
        بازگشت به صفحه اصلی
      </b-button>
    </div>

  </div>

  <div class="school-page" v-else>
    <b-container fluid class="hero-school px-4">

      <div class="hero-content">
        <b-row class="align-items-center mb-5">
          <!-- متن -->
          <b-col cols="12" md="6" class="hero-text">
            <h1 class="hero-title">{{ schoolInfoData?.name }}</h1>
            <h4 class="hero-subtitle"> همراهی در مسیر رشد و دانایی </h4>
            <p class="hero-desc"> نمایی کامل از کیفیت آموزشی و زیرساخت‌های مدرسه </p>
            <!-- <div class="logo-container">
                <img :src="schoolInfoData?.logo || '/assets/img/logo1.svg'" class=" rotating-logo"/>
              </div> -->
          </b-col>
          <!-- تصویر -->
          <b-col cols="12" md="6" class="hero-image">
            <img :src="schoolInfoData?.coverImage || '/assets/img/logo1.svg'" class="main-image" />
          </b-col>
        </b-row>
        <b-row class="top-info-row mt-5">
          <b-col cols="12" md="3">
            <div class="rowbartop reveal-box">
              <img src="/assets/img/school.png" />
              <span>{{ schoolInfoData?.name }}</span>
            </div>
          </b-col>
          <b-col cols="12" md="3">
            <div class="rowbartop reveal-box">
              <img src="/assets/img/phone.png" />
              <span>{{ schoolInfoData?.phone }}</span>
            </div>
          </b-col>
          <b-col cols="12" md="6">
            <div class="rowbartop reveal-box">
              <img src="/assets/img/location.png" />
              <span>{{ schoolInfoData?.address }}</span>
            </div>
          </b-col>
        </b-row>
      </div>
      <!-- فلش اسکرول -->
      <div class="scroll-indicator" @click="scrollToSection">
        <span class="mouse">
          <span class="wheel"></span>
        </span>
        <div class="arrow"></div>
      </div>

    </b-container>


    <!-- محتوای اصلی با قابلیت اسکرول -->
    <b-container id="school-section">
      <b-row class="top-info-row">
        <b-col cols="12" class="section-header">
          <h2 class="section-title">پروفایل مدرسه</h2>
          <div class="title-underline"></div>
        </b-col>

        <b-col cols="12" md="3">
          <div class="profile-card reveal-box" role="button" tabindex="0" @click="openProfileModal('schoolInfo')"
            @keyup.enter="openProfileModal('schoolInfo')">
            <div class="icon-wrapper">
              <img src="/assets/img/row21.png" />
            </div>
            <p>اطلاعات مدرسه</p>
            <div class="card-hover-effect"></div>
          </div>
        </b-col>
        <b-col cols="12" md="3">
          <div class="profile-card reveal-box" role="button" tabindex="0" @click="openProfileModal('physicalEquipment')"
            @keyup.enter="openProfileModal('physicalEquipment')">
            <div class="icon-wrapper">
              <img src="/assets/img/row22.png" />
            </div>
            <p>وضعیت تجهیزات فیزیکی</p>
            <div class="card-hover-effect"></div>
          </div>
        </b-col>

        <b-col cols="12" md="3">
          <div class="profile-card reveal-box" role="button" tabindex="0" @click="openProfileModal('smartFacilities')"
            @keyup.enter="openProfileModal('smartFacilities')">
            <div class="icon-wrapper">
              <img src="/assets/img/row23.png" />
            </div>
            <p>امکانات فناورانه و هوشمند</p>
            <div class="card-hover-effect"></div>
          </div>
        </b-col>

        <b-col cols="12" md="3">
          <div class="profile-card reveal-box">
            <router-link :to="`/school/${schoolInfoData?.schoolId}/teachers`">
              <div class="icon-wrapper">
                <img src="/assets/img/row24.png" />
              </div>
              <p>پروفایل کارکنان و کادر آموزشی</p>
              <div class="card-hover-effect"></div>
            </router-link>
          </div>
        </b-col>
      </b-row>
      <b-modal v-model="showProfileModal" size="xl" :title="activeProfile.title" centered hide-footer modal-class="school-profile-modal"
        body-class="school-profile-modal-body">
        <p class="profile-modal-desc">{{ activeProfile.description }}</p>
        <ul class="profile-detail-list" v-if="activeProfile.items?.length">
          <li v-for="(item, index) in activeProfile.items" :key="`${activeProfile.key}-${index}`">
            <span class="detail-label">{{ item.label }}</span>
            <span class="detail-value">{{ item.value }}</span>
          </li>
        </ul>
      </b-modal>

      <b-card class="mb-4 map-card">
        <h5 class="mb-3">موقعیت مدرسه روی نقشه</h5>
        <iframe class="school-map w-100" :src="mapEmbedUrl" loading="lazy"
          referrerpolicy="no-referrer-when-downgrade"></iframe>
      </b-card>

      <!-- ===== خبر ویژه ===== -->
      <b-card v-if="featured" class="featured-news mb-4">
        <div class="featured-wrapper">
          <img :src="featured.image" class="featured-img">
          <div class="featured-content">
            <span class="badge badge-warning mb-2">این هفته در مدرسه</span>
            <h4>{{ featured.title }}</h4>
            <p class="summary"> {{ featured.summary }} </p>
            <b-button variant="primary" :to="`/school/${schoolInfoData?.schoolId}/news/${featured.id}`">
              مشاهده خبر
            </b-button>
          </div>
        </div>
      </b-card>

      <!-- ===== آخرین اخبار ===== -->
      <h5 class="mb-3">آخرین اخبار</h5>
      <b-row>
        <b-col md="4" v-for="item in news" :key="item.id">
          <b-card :img-src="item.image" img-top class="mb-4 news-card">
            <h6>{{ item.title }}</h6>
            <small class="text-muted">{{ item.date }}</small>
            <p class="mt-2">{{ item.summary }}</p>
            <b-button size="sm" variant="outline-primary" :to="`/school/${schoolInfoData?.schoolId}/news/${item.id}`">
              ادامه
            </b-button>
          </b-card>
        </b-col>
      </b-row>
    </b-container>

    <!-- ===== آمار مدرسه ===== -->
    <section class="school-stats" ref="statsSection">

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
      schoolInfoData: {
        ...defaultSchoolInfoData
      },
      featured: null,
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
    if(this.$route.params.schoolId)
    this.schoolInfoData.schoolId = this.$route.params.schoolId;
    if (!this.schoolInfoData?.schoolId) {
      this.pageError = "کد مدرسه مشخص نشده است";
      return;
    }
    this.loadData();
  },
  mounted() {
  }, computed: {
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
    initStatsObserver() {

      const section = this.$refs.statsSection;

      // اگر وجود ندارد (مثلا صفحه خطا نمایش داده شده)
      if (!section) return;

      const observer = new IntersectionObserver(entries => {
        entries.forEach(entry => {
          if (entry.isIntersecting && !this.statsStarted) {
            this.statsStarted = true;
            this.startCounters();
          }
        });
      }, { threshold: 0.4 });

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
    scrollToSection() {
      const el = document.getElementById("school-section");
      if (!el) return;

      window.scrollTo({
        top: el.offsetTop - 20,
        behavior: "smooth"
      });
    }, openProfileModal(key) {
      const selectedProfile = this.profileDetails[key];
      if (!selectedProfile) return;
      const profileItems = this.schoolInfoItems[key] || [];

      this.activeProfile = {
        ...selectedProfile,
        items: [...profileItems]
      };
      this.showProfileModal = true;
    },
    setupScrollObserver() {
      const boxes = document.querySelectorAll('.reveal-box');
      const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry, index) => {
          if (entry.isIntersecting) {
            setTimeout(() => {
              entry.target.classList.add('show-box');
            }, index * 250);
            observer.unobserve(entry.target);
          }
        });
      }, { threshold: 0.25 });

      boxes.forEach(box => {
        observer.observe(box);
      });
    },
    async loadData() {

      this.loading = true;

      try {

        // اینجا بعدا API واقعی میاد
        // اگر مدرسه پیدا نشد:
        const schoolExists = true; // ← بعداً پاسخ API

        if (!schoolExists) {
          this.pageError = "مدرسه‌ای با این کد در سامانه ثبت نشده است";
          return;
        }

        // ===== MOCK =====
        this.featured = {
          id: 1,
          title: "برگزاری جشن دهه فجر",
          summary: "مراسم با حضور دانش‌آموزان و اولیا برگزار شد.",
          image: "/assets/img/im4.png"
        };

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
          { id: 1, title: "مسابقات 1", summary: "دانش‌آموزان مقام دوم منطقه را کسب کردند", date: "1404/11/02", image: "/assets/img/im1.png" }, { id: 2, title: "مسابقات 2", summary: "دانش‌آموزان مقام دوم منطقه را کسب کردند", date: "1404/11/02", image: "/assets/img/im2.png" }, { id: 3, title: "مسابقات 3", summary: "دانش‌آموزان مقام دوم منطقه را کسب کردند", date: "1404/11/02", image: "/assets/img/im3.png" }
        ];
        document.title = this.schoolInfoData?.name + ' | سامانه مدارس';

      } catch (e) {
        this.pageError = "خطا در ارتباط با سرور";
      }
      finally {
        this.loading = false;

        // بعد از لود واقعی DOM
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
.school-page {
  min-height: 100vh;
  display: flex;
  flex-direction: column;
}

.hero-school {
  position: relative;
  display: flex;
  align-items: center;
  background: linear-gradient(135deg, #eaf3ff, #ffffff);
  padding: 10px 10px;
  border-radius: 0 0 18px 18px;
  margin-bottom: 20px;
  overflow: hidden;
  width: 100%;
  height: 100vh;
  flex-shrink: 0;
}

.hero-content {
  width: 100%;
  margin-top: -20vh;
}

.main-content {
  flex: 1;
  overflow-y: auto;
  padding: 0 40px 40px 40px;
  max-height: calc(100vh - 400px);
  /* تنظیم بر اساس ارتفاع هرو */
}

/* تنظیم برای موبایل */
@media (max-width: 768px) {
  .hero-school {
    padding: 40px 20px;
  }

  .main-content {
    padding: 0 20px 20px 20px;
    max-height: calc(100vh - 500px);
  }
}

/* تنظیم برای نمایشگرهای بزرگتر */
@media (min-width: 1200px) {
  .main-content {
    max-height: calc(100vh - 450px);
  }
}

.featured-wrapper {
  display: flex;
  gap: 20px;
}

.featured-img {
  width: 50%;
  object-fit: cover;
  border-radius: 8px;
  max-height: 300px;
}

.featured-content {
  flex: 1;
}

.summary {
  color: #555;
}

.news-card img {
  height: 180px;
  object-fit: cover;
}

@media (max-width: 768px) {
  .featured-wrapper {
    flex-direction: column;
  }

  .featured-img {
    width: 100%;
    max-height: 250px;
  }
}

.top-info-row {
  margin-top: 20px;
}

.rowbartop {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 10px;
  background: #2671BF;
  color: white;
  padding: 18px 12px;
  border-radius: 12px;
  transition: 0.25s;
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
}

.rowbartop img {
  width: 24px;
  height: 24px;
  background-color: #fff;
  padding: 5px;
  border-radius: 10px;
}

.rowbartop span {
  font-size: 15px;
  font-weight: 600;
}

.top-info-row>div {
  margin-bottom: 15px;
}

.rowbartop:hover {
  transform: translateY(-4px);
  background: #1f5da0;
  box-shadow: 0 10px 18px rgba(0, 0, 0, 0.25);
}

/* انیمیشن‌های هرو */
.hero-text {
  text-align: right;
}

.hero-title {
  font-size: 42px;
  font-weight: 800;
  color: #1f3c88;
  margin-bottom: 15px;
  opacity: 0;
  transform: translateY(40px);
  animation: fadeUp 0.9s ease forwards;
}

.hero-subtitle {
  font-size: 22px;
  color: #2671BF;
  margin-bottom: 15px;
  opacity: 0;
  transform: translateY(40px);
  animation: fadeUp 0.9s ease forwards;
  animation-delay: .3s;
}

.hero-desc {
  font-size: 16px;
  color: #444;
  opacity: 0;
  transform: translateY(40px);
  animation: fadeUp 0.9s ease forwards;
  animation-delay: .6s;
}

.hero-image {
  text-align: center;
}

.main-image {
  width: 100%;
  max-height: 380px;
  object-fit: contain;
  filter: drop-shadow(0 18px 30px rgba(0, 0, 0, 0.2));
  opacity: 0;
  transform: translateX(60px);
  animation: fadeImage 1.2s ease forwards;
  animation-delay: .5s;
}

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

@media (max-width: 768px) {
  .hero-text {
    text-align: center;
    margin-bottom: 25px;
  }

  .hero-title {
    font-size: 30px;
  }

  .hero-subtitle {
    font-size: 18px;
  }
}

.reveal-box {
  opacity: 0;
  text-align: center;
  transform: translateY(60px) scale(.9);
}

.reveal-box p {
  text-align: center;
  background-color: #1f3c88;
  padding: 5px;
  border-radius: 10px;
  color: #fff;
}

.show-box {
  animation: schoolBox 0.8s cubic-bezier(.18, .89, .32, 1.28) forwards;
}

@keyframes schoolBox {
  0% {
    opacity: 0;
    transform: translateY(60px) scale(.85);
  }

  60% {
    opacity: 1;
    transform: translateY(-8px) scale(1.05);
  }

  100% {
    opacity: 1;
    transform: translateY(0) scale(1);
  }
}

.rowbartop {
  cursor: pointer;
  position: relative;
  overflow: hidden;
}

.rowbartop::after {
  content: '';
  position: absolute;
  top: 0;
  left: -120%;
  width: 120%;
  height: 100%;
  background: linear-gradient(120deg, transparent, rgba(255, 255, 255, .35), transparent);
  transition: .6s;
}

.rowbartop:hover::after {
  left: 120%;
}

/* رفع مشکل لینک‌های to */
a {
  text-decoration: none;
}

/* استایل بخش پروفایل مدرسه */
.section-header {
  margin-bottom: 30px;
  text-align: center;
}

.section-title {
  color: #FE8660;
  font-size: 28px;
  font-weight: 700;
  margin-bottom: 15px;
  display: inline-block;
  position: relative;
}

.title-underline {
  width: 80px;
  height: 4px;
  background: linear-gradient(90deg, #FE8660, #FFB347);
  margin: 0 auto;
  border-radius: 2px;
  position: relative;

  &::before,
  &::after {
    content: '';
    position: absolute;
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: #FE8660;
    top: -1px;
  }

  &::before {
    right: -10px;
  }

  &::after {
    left: -10px;
  }
}

.profile-card {
  transition: all 0.3s ease;
  height: 100%;
  padding: 10%;
  cursor: pointer;

  &:hover {
    transform: translateY(-8px);
    border-color: rgba(254, 134, 96, 0.3);

    p {
      color: #FE8660;
      z-index: 2;
    }

    .icon-wrapper {
      transform: scale(0.8) rotate(1deg);
    }


  }
}

.icon-wrapper {
  transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);

  img {
    width: 100%;
    transition: all 0.3s ease;
  }
}


.card-hover-effect {
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  height: 4px;
  background: linear-gradient(90deg, #FE8660, #FFB347);
  transform: scaleX(0);
  transition: transform 0.3s ease;
  transform-origin: right;
}

.profile-card:hover .card-hover-effect {
  transform: scaleX(1);
  transform-origin: left;
}

.profile-detail-list {
  margin: 0;
  padding: 0;
  list-style: none;
  overflow-y: auto;
  padding-left: 2px;
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 10px 16px;
}

.profile-detail-list li {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 10px;
  padding: 10px 0;
  border-bottom: 1px dashed #d7dce2;
  align-items: flex-start;
  gap: 16px;
  padding: 12px 0;
  border-bottom: 1px dashed #d7dce2;
}

.profile-modal-desc {
  color: #5d6a79;
  margin-bottom: 12px;
}

.detail-label {
  font-weight: 600;
  color: #2e3d4f;
}

.detail-value {
  color: #2671BF;
  font-weight: 500;
   text-align: left;
  direction: rtl;
  word-break: break-word;
  max-width: 58%;
}


:deep(.school-profile-modal .modal-title) {
  font-size: 1.1rem;
  font-weight: 700;
}

:deep(.school-profile-modal-body) {
  padding: 1rem 1.25rem;
}

/* تنظیمات ریسپانسیو */
@media (max-width: 768px) {
  .section-title {
    font-size: 24px;
  }

:deep(.school-profile-modal .modal-dialog) {
    max-width: calc(100vw - 1rem);
    margin: 0.5rem auto;
  }

  :deep(.school-profile-modal-body) {
    padding: 0.75rem;
  }

  .profile-modal-desc {
    font-size: 14px;
  }

  .profile-detail-list {
    max-height: 62vh;
  }

  .profile-detail-list li {
    flex-direction: column;
    align-items: stretch;
    gap: 6px;
  }

  .detail-label,
  .detail-value {
    width: 100%;
    max-width: 100%;
    text-align: right;
  }
  .icon-wrapper {
    width: 70px;
    height: 70px;

    img {
      width: 35px;
      height: 35px;
    }
  }

  .profile-card p {
    font-size: 14px;
  }
}

/* انیمیشن مخصوص کارت‌ها */
.reveal-box {
  opacity: 0;
  transform: translateY(30px);
}

.show-box {
  animation: slideUpFade 0.6s ease forwards;
}

@keyframes slideUpFade {
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

/* اضافه کردن تاخیر برای هر کارت */
.col-md-3:nth-child(2) .profile-card {
  animation-delay: 0.1s;
}

.col-md-3:nth-child(3) .profile-card {
  animation-delay: 0.2s;
}

.col-md-3:nth-child(4) .profile-card {
  animation-delay: 0.3s;
}

.col-md-3:nth-child(5) .profile-card {
  animation-delay: 0.4s;
}

/* محل فلش */
.scroll-indicator {
  position: absolute;
  bottom: 100px;
  left: 50%;
  transform: translateX(-50%);
  cursor: pointer;
  display: flex;
  flex-direction: column;
  align-items: center;
  z-index: 5;
}

/* شکل موس */
.mouse {
  width: 28px;
  height: 46px;
  border: 2px solid #2671BF;
  border-radius: 18px;
  display: flex;
  justify-content: center;
  align-items: flex-start;
  padding-top: 6px;
}

/* چرخ موس */
.wheel {
  width: 4px;
  height: 8px;
  background: #2671BF;
  border-radius: 3px;
  animation: wheelMove 1.6s infinite;
}

/* فلش */
.arrow {
  margin-top: 8px;
  width: 14px;
  height: 14px;
  border-right: 3px solid #2671BF;
  border-bottom: 3px solid #2671BF;
  transform: rotate(45deg);
  animation: arrowBounce 1.6s infinite;
}

/* حرکت چرخ موس */
@keyframes wheelMove {
  0% {
    opacity: 0;
    transform: translateY(0);
  }

  40% {
    opacity: 1;
  }

  80% {
    transform: translateY(12px);
    opacity: 0;
  }

  100% {
    opacity: 0;
  }
}

/* حرکت فلش */
@keyframes arrowBounce {

  0%,
  100% {
    transform: rotate(45deg) translateY(0);
  }

  50% {
    transform: rotate(45deg) translateY(6px);
  }
}

/* ===== نوار آمار ===== */
.school-stats {
  background: #2f6fb0;
  color: white;
  padding: 55px 0;
  margin-top: 60px;
}

.stats-row {
  text-align: center;
}

.stat-item {
  position: relative;
  padding: 20px 10px;
}

/* خط جداکننده عمودی */
.stat-item:not(:last-child)::after {
  content: '';
  position: absolute;
  top: 20%;
  left: 0;
  width: 1px;
  height: 60%;
  background: rgba(255, 255, 255, .35);
}

.stat-icon {
  width: 58px;
  margin-bottom: 15px;
  opacity: .95;
}

.stat-number {
  font-size: 34px;
  font-weight: 800;
  margin-bottom: 6px;
}

.stat-title {
  font-size: 15px;
  opacity: .95;
}

/* موبایل */
@media (max-width:768px) {

  .stat-item:not(:last-child)::after {
    display: none;
  }

  .stat-number {
    font-size: 26px;
  }

  .stat-icon {
    width: 46px;
  }
}

.school-error {
  height: 100vh;
  display: flex;
  justify-content: center;
  align-items: center;
  background: #f4f7fb;
}

.error-box {
  background: white;
  padding: 45px 55px;
  border-radius: 18px;
  text-align: center;
  box-shadow: 0 10px 35px rgba(0, 0, 0, .12);
}

.error-img {
  width: 120px;
  margin-bottom: 20px;
  opacity: .9;
}

.error-box h3 {
  color: #d9534f;
  margin-bottom: 10px;
}

.error-box p {
  color: #555;
  margin-bottom: 20px;
}

.rotating-logo {
  width: 100%;
  max-height: 120px;
  object-fit: contain;
  transform: translateX(60px);
  animation:
    fadeImage 1.2s ease forwards,
    spin 16s linear infinite;
  transform-origin: center center;

  &:hover {
    animation:
      fadeImage 1.2s ease forwards,
      spin 8s linear infinite;
    /* دوبرابر سریع‌تر در هاور */
    filter: drop-shadow(0 25px 40px rgba(254, 134, 96, 0.4));
  }
}

@keyframes spin {
  from {
    transform: rotate(0deg);
  }

  to {
    transform: rotate(360deg);
  }
}
</style>