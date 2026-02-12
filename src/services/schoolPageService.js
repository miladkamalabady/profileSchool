import { schoolPages } from "@/mock/schoolPages";

function delay(ms) {
  return new Promise(resolve => setTimeout(resolve, ms));
}

export default {

  async getAll() {
    await delay(600); // شبیه اینترنت 😄
    return {
      status: true,
      data: schoolPages
    };
  },

  async getBySlug(slug) {
    await delay(500);

    const page = schoolPages.find(p => p.slug === slug);

    return {
      status: !!page,
      data: page || null
    };
  }
};
