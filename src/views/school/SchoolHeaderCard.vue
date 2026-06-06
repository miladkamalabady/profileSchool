<template>
  <div class="school-header-card">
    <b-container fluid class="school-header-toggle"  @click="toggleExpand">
      <b-row class="align-items-stretch">
        
        <b-col cols="12" md="12" v-show="isExpanded" class="mb-4 mb-md-0">
          <div class="school-info-main">
            
            <h1 class="school-name">مدرسه {{ schoolInfoData?.schoolName }}</h1>
            
            <div class="school-tags">
              <span class="tag">
                <i class="tag-icon">👧</i>
                {{ schoolInfoData?.gender }}
              </span>
              <span class="tag">
                <i class="tag-icon">⭐</i>
                {{ schoolInfoData?.administrationType }}
                
              <span class="rating-count" v-if="averageRating?.totalRecord">({{ averageRating?.totalRecord }} نظر والدین)</span>
              </span>
            </div>
            
            <div class="rating-section" v-if="averageRating?.teachingQuality">
              <div class="stars">
                
                <span v-for="i in 5" :key="i" class="star" 
                      :class="{ filled: i <= Math.round(averageRating?.teachingQuality) }">★</span>
                      <span class="small">کیفیت آموزش</span>
                      
              <span class="rating-score" v-if="averageRating?.teachingQuality">({{ averageRating?.teachingQuality }})</span>
              </div>
              <div class="stars">
                
                <span v-for="i in 5" :key="i" class="star" 
                      :class="{ filled: i <= Math.round(averageRating?.managementCommunication) }">★</span>
                      <span class="small">مدیریت و ارتباط با والدین</span>
                      
              <span class="rating-score" v-if="averageRating?.managementCommunication">({{ averageRating?.managementCommunication }})</span>
              </div>
              <div class="stars">
                
                <span v-for="i in 5" :key="i" class="star" 
                      :class="{ filled: i <= Math.round(averageRating?.schoolEnvironment) }">★</span>
                      <span class="small">محیط و فضای مدرسه</span>
                      
              <span class="rating-score" v-if="averageRating?.schoolEnvironment">({{ averageRating?.schoolEnvironment }})</span>
              </div>

            </div>
            
            <!-- <div class="school-description">
              <p>{{ schoolDescription }}</p>
            </div>
             -->
          </div>
        </b-col>
        
        <!-- سمت چپ: کارت‌های آماری و اطلاعات -->
        <b-col v-if="false" cols="12" md="5">
          <div class="stats-cards-grid">
            <!-- کارت مقطع تحصیلی -->
            <div class="stat-card" >
              <div class="stat-icon"> <span class="stat-label">مقطع تحصیلی</span></div>
              <div class="stat-content">
                
                <strong class="stat-value">{{ educationalLevelText }}</strong>
              </div>
            </div>
                        
            <!-- کارت ظرفیت -->
            <div class="stat-card" >
              <div class="stat-icon"> <span class="stat-label">تعداد دانش آموز</span></div>
              <div class="stat-content">
                
                <strong class="stat-value">{{ schoolInfoData?.studentCount || '-' }} </strong>
              </div>
            </div>
            
            <!-- کارت استان/شهر -->
            <div class="stat-card">
              <div class="stat-icon"> <span class="stat-label">استان / شهر</span></div>
              <div class="stat-content">
                
                <strong class="stat-value">{{ cityName }}</strong>
              </div>
            </div>
            
            <!-- کارت تلفن -->
            <div class="stat-card " >
              <div class="stat-icon"> <span class="stat-label">تعداد کادر مدرسه</span></div>
              <div class="stat-content">
                
                <strong class="stat-value" dir="ltr">{{ schoolInfoData?.teacherCount || '-' }}</strong>
              </div>
            </div>
            
          </div>
          <b-button variant="primary" class="contact-btn mt-2" >
                <i class="btn-icon">📞</i>
                تماس با مدرسه
              </b-button>
        </b-col>
        
      </b-row>
    </b-container>
  </div>
</template>

<script>
export default {
  name: 'SchoolHeaderCard',
  props: {
    schoolInfoData: {
      type: Object,
      default: null
    },
    averageRating: {
      type: Object,
      default: null
    },
  },
  data() {
    return {
      isExpanded:false,
      schoolDescription: 'مدرسه‌ای برای رشد، خلاقیت و آینده‌ای روشن ✨ با کادر آموزشی مجرب و فضای آموزشی استاندارد'
    }
  },
  computed: {
    educationalLevelText() {
      const levelMap = {
    0: "نامشخص",
    1: "پيش دبستاني",
    2: "دوره ابتدایی 5 ساله",
    3: "دوره ابتدایی توصیفی",
    4: "دوره راهنمایی سه ساله",
    5: "دوره متوسطه اول",
    6: "متوسطه سالی واحدی - نظری",
    7: "متوسطه سالی واحدی - هنرستان فنی",
    8: "متوسطه سالی واحدی - هنرستان حرفه ای",
    9: "متوسطه سالی واحدی - هنرستان کشاورزی",
    10: "متوسطه سالی واحدی - هنرستان کاردانش",
    11: "متوسطه دوم - نظری",
    12: "متوسطه دوم - هنرستان فنی",
    13: "متوسطه دوم - هنرستان حرفه ای",
    14: "متوسطه دوم - هنرستان کشاورزی",
    15: "متوسطه دوم - هنرستان کاردانش"
};

 return  levelMap[this.schoolInfoData.educationalLevel] || this.schoolInfoData.educationalLevel;
    },
    cityName() {
      const city = this.schoolInfoData?.city || ''
      const province = this.schoolInfoData?.province || ''
      return province ? `${province} / ${city}` : city || '-'
    }
  },
  methods: {
    callSchool() {
      if (this.schoolInfoData?.phone) {
        window.location.href = `tel:${this.schoolInfoData.phone}`
      } 
    },
     toggleExpand() {
      this.isExpanded = !this.isExpanded
      // ذخیره وضعیت در localStorage
      localStorage.setItem('schoolHeaderExpanded', this.isExpanded)
    },
  }
}
</script>

<style scoped lang="scss">
.school-header-card {
  background: linear-gradient(135deg, #ffffffa8 0%, #f8fbffb0 100%);
  border-radius: 40px;
  padding: 15px 0 15px;
  position: relative;
  overflow: hidden;
  width: max-content;
}

.school-info-main {
  @media (max-width: 768px) {
    padding-left: 0;
    text-align: center;
  }
}

.school-badge {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  background: linear-gradient(135deg, #2671BF, #1f3c88);
  padding: 6px 15px;
  border-radius: 30px;
  margin-bottom: 20px;
  box-shadow: 0 4px 12px rgba(38, 113, 191, 0.3);
  
  .badge-icon {
    font-size: 16px;
  }
  
  .badge-text {
    color: white;
    font-size: 12px;
    font-weight: 500;
  }
}

.school-name {
  font-size: 36px;
  font-weight: 800;
  color: #1f3c88;
  margin-bottom: 5px;
  line-height: 1.3;
  
  @media (max-width: 768px) {
    font-size: 28px;
  }
}

.school-tags {
  display: flex;
  flex-wrap: wrap;
  gap: 2px;
  margin-bottom: 2px;
  
  @media (max-width: 768px) {
    justify-content: center;
  }
  
  .tag {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    background: #f0f4fa;
    padding: 5px 12px;
    border-radius: 20px;
    font-size: 13px;
    color: #2671BF;
    
    .tag-icon {
      font-size: 14px;
    }
  }
}

.rating-section {
  // display: flex;
  // align-items: center;
  // flex-wrap: wrap;
  gap: 2px;
  margin-bottom: 2px;
  
  @media (max-width: 768px) {
    justify-content: center;
  }
  
  .stars {
    display: flex;
    gap: 2px;
    
    .star {
      font-size: 20px;
      color: #e0e0e0;
      
      &.filled {
        color: #ffc107;
        text-shadow: 0 0 5px rgba(255, 193, 7, 0.5);
      }
    }
  }
  
  .rating-score {
    font-size: 14px;
    font-weight: 700;
    color: #1f3c88;
  }
  
  .rating-count {
    font-size: 13px;
    color: #6c757d;
  }
}

.school-description {
  margin-bottom: 25px;
  
  p {
    font-size: 15px;
    color: #555;
    line-height: 1.6;
  }
}

.action-buttons {
  display: flex;
  flex-wrap: wrap;
  gap: 15px;
  
  @media (max-width: 768px) {
    justify-content: center;
  }
  
  .contact-btn, .virtual-tour-btn {
    padding: 10px 24px;
    border-radius: 30px;
    font-weight: 500;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    transition: all 0.3s ease;
    
    .btn-icon {
      font-size: 16px;
    }
    
    &:hover {
      transform: translateY(-2px);
    }
  }
  
  .contact-btn {
    background: linear-gradient(135deg, #2671BF, #1f3c88);
    border: none;
    box-shadow: 0 4px 12px rgba(38, 113, 191, 0.3);
  }
  
  .virtual-tour-btn {
    border: 2px solid #2671BF;
    color: #2671BF;
    background: transparent;
    
    &:hover {
      background: #2671BF;
      color: white;
    }
  }
}

.stats-cards-grid {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 15px;
  
  @media (max-width: 768px) {
    grid-template-columns: repeat(3, 1fr);
  }
  
  @media (max-width: 480px) {
    grid-template-columns: repeat(2, 1fr);
  }
}

.stat-card {
  background: white;
  border-radius: 20px;
  padding: 5px;
  // display: flex;
  align-items: center;
  gap: 12px;
  transition: all 0.3s ease;
  cursor: pointer;
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
  border: 1px solid rgba(38, 113, 191, 0.1);
  
  &:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 20px rgba(38, 113, 191, 0.15);
    border-color: rgba(38, 113, 191, 0.3);
    
    .stat-icon {
      transform: scale(1.1);
    }
  }
  
  .stat-icon {
    font-size: 22px;
    transition: all 0.3s ease;
    
    @media (max-width: 768px) {
      font-size: 28px;
    }
  }
  .stat-label {
      font-size: 11px;
      color: #6c757d;
      margin-bottom: 4px;
    }
  .stat-content {
    flex: 1;
    
    
    
    .stat-value {
      font-size: 14px;
      font-weight: 600;
      color: #1f3c88;
      display: block;
      line-height: 1.3;
      
      @media (max-width: 768px) {
        font-size: 12px;
      }
    }
  }
  
  &.call-card {
    background: linear-gradient(135deg, #2671BF, #1f3c88);
    
    .stat-icon, .stat-label, .stat-value {
      color: white;
    }
    
    &:hover {
      background: linear-gradient(135deg, #1f3c88, #2671BF);
    }
  }
}
</style>