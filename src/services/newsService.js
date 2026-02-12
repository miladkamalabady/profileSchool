import { newsDB } from "@/mock/news";

function delay(ms) {
  return new Promise(resolve => setTimeout(resolve, ms));
}

export default {

  async getAll() {
    await delay(400);
    return { status: true, data: newsDB };
  },

  async delete(id) {
    await delay(300);
    const index = newsDB.findIndex(n => n.id === id);
    if (index !== -1) newsDB.splice(index, 1);
    return { status: true };
  },

  async update(news) {
    await delay(400);

    const index = newsDB.findIndex(n => n.id === news.id);
    if (index !== -1) {
      newsDB[index] = news;
    }

    return { status: true };
  },

  // فقط یک خبر می‌تواند featured باشد
  async setFeatured(id) {
    await delay(300);

    newsDB.forEach(n => n.featured = false);

    const item = newsDB.find(n => n.id === id);
    if (item) item.featured = true;

    return { status: true };
  }
};
