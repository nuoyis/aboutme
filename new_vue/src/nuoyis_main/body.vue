<template>
  <video-bg :sources="[videoSrc]" :img="poster"></video-bg>

  <div class="nuoyis_body">
    <!-- 左侧导航 -->
    <div class="nuoyis_body_left">
      <button
        v-for="(section, index) in sections"
        :key="section.slug"
        :class="[
          'left-nav-item',
          index === activeIndex ? 'left-nav-item--active' : ''
        ]"
        @click="tab(index)"
      >
        {{ section.title }}
      </button>
    </div>

    <!-- 右侧内容区 -->
    <div class="nuoyis_body_right">
      <div
        v-for="(section, index) in sections"
        :key="section.slug"
        v-show="index === activeIndex"
        class="nuoyis_body_right_text"
      >
        <div v-html="section.html"></div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { onMounted, ref } from 'vue'
import VideoBg from 'vue-videobg'
import { staticSections } from '@/content/staticSections'
import { fetchSiteSections } from '@/services/siteContent'
import type { SiteSection } from '@/types/site'

const base: string = import.meta.env.BASE_URL
const videoSrc: string = `${base}static/video/background.mp4`
const poster: string = `${base}static/images/bg.jpg`

const sections = ref<SiteSection[]>(staticSections)
const activeIndex = ref<number>(0)

function tab(index: number): void {
  activeIndex.value = index
}

onMounted(async () => {
  const remote = await fetchSiteSections()
  if (remote && remote.length > 0) {
    sections.value = remote
    if (activeIndex.value >= remote.length) {
      activeIndex.value = 0
    }
  }
})
</script>

<style scoped>
/* ========== Layout ========== */
.nuoyis_body{
  height: 65vh;
  padding-top: 10vh;
  display: flex;
  gap: 1.25rem;
  width: min(78vw, 940px);
  margin: 0 auto;
}

/* ========== 左侧导航 ========== */
.nuoyis_body_left {
  flex-shrink: 0;
  width: clamp(140px, 16vw, 180px);
  background: #6495ED;
  color: #fff;
  border-radius: 16px;
  padding: 6px;
  display: flex;
  flex-direction: column;
  overflow-y: auto;
  transition: all 0.3s;
}

.nuoyis_body_left::-webkit-scrollbar {
  width: 0;
}

.left-nav-item {
  display: block;
  width: 100%;
  text-align: left;
  padding: 10px 14px;
  font-size: clamp(14px, 1.3vw, 16px);
  color: #fff;
  background: transparent;
  border: none;
  border-left: 3px solid transparent;
  cursor: pointer;
  white-space: nowrap;
  transition: all 0.3s ease;
  font-family: inherit;
}

.left-nav-item:hover {
  background: rgba(255, 255, 255, 0.12);
}

.left-nav-item--active {
  border-left-color: #fff;
  background: rgba(255, 255, 255, 0.2);
  font-weight: 700;
}

/* ========== 右侧内容区 ========== */
.nuoyis_body_right {
  flex: 1;
  min-width: 0;
  max-width: 760px;
  height: 100%;
  background-color: #ffffffb3;
  opacity: .7;
  border-radius: 16px;
  overflow-y: auto;
}

.nuoyis_body_right::-webkit-scrollbar {
  width: 6px;
}
.nuoyis_body_right::-webkit-scrollbar-thumb {
  background: rgba(100, 149, 237, 0.5);
  border-radius: 3px;
}

.nuoyis_body_right_text {
  color: #2c3e50;
  line-height: 160%;
  letter-spacing: 1px;
  padding: 10px 14px;
  font-size: clamp(13px, 1vw, 15px);
}

.nuoyis_body_right_text img {
  max-width: 100%;
  height: auto;
  border-radius: 8px;
}

/* Markdown 内容（v-html 不受 scoped 影响，需要 :deep） */
.nuoyis_body_right_text :deep(h1),
.nuoyis_body_right_text :deep(h2),
.nuoyis_body_right_text :deep(h3),
.nuoyis_body_right_text :deep(h4) {
  margin: 14px 0 8px;
  line-height: 135%;
}

.nuoyis_body_right_text :deep(p) {
  margin: 8px 0;
}

.nuoyis_body_right_text :deep(ul),
.nuoyis_body_right_text :deep(ol) {
  margin: 8px 0 8px 22px;
  padding-left: 0;
}

.nuoyis_body_right_text :deep(ul) {
  list-style: disc;
}

.nuoyis_body_right_text :deep(ol) {
  list-style: decimal;
}

.nuoyis_body_right_text :deep(li) {
  margin: 4px 0;
}

.nuoyis_body_right_text :deep(a) {
  color: #1d4ed8;
}

.nuoyis_body_right_text :deep(code) {
  background: rgba(15, 23, 42, 0.08);
  border-radius: 4px;
  padding: 1px 5px;
}

.nuoyis_body_right_text :deep(pre) {
  background: rgba(15, 23, 42, 0.06);
  border-radius: 8px;
  padding: 10px 12px;
  overflow: auto;
}

.nuoyis_body_right_text :deep(blockquote) {
  margin: 10px 0;
  padding: 4px 12px;
  border-left: 3px solid rgba(44, 62, 80, 0.35);
  opacity: .9;
}

.nuoyis_body_right_text :deep(img) {
  max-width: 100%;
  height: auto;
  border-radius: 8px;
}

/* ========== 视频背景 ========== */
.VideoBg {
  position: fixed !important;
  top: 0 !important;
  left: 0 !important;
  width: 100% !important;
  height: 100% !important;
  overflow: hidden;
  z-index: -1;
}

.videoContainer:before {
  content: "";
  position: absolute;
  width: 100%;
  height: 100%;
  display: block;
  z-index: -1;
  top: 0;
  left: 0;
  background: rgba(25, 29, 34, 0.35);
}

.fullscreenVideo {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

/* ========== 手机版 ========== */
@media (max-width: 800px) {
  .nuoyis_body {
    flex-direction: column;
    width: 92vw;
    padding-top: 2vh;
    gap: 10px;
  }

  .nuoyis_body_left {
    width: 100%;
    flex-shrink: 0;
    flex-direction: row;
    align-items: center;
    overflow-x: auto;
    overflow-y: hidden;
    white-space: nowrap;
    border-radius: 12px;
    padding: 4px 8px;
    -webkit-overflow-scrolling: touch;
  }

  .left-nav-item {
    width: auto;
    flex-shrink: 0;
    white-space: nowrap;
    padding: 6px 14px;
    font-size: 14px;
    border-left: 0;
    border-bottom: 3px solid transparent;
    border-radius: 6px;
  }

  .left-nav-item--active {
    border-bottom: 3px solid #fff;
    border-left-color: transparent;
    background: rgba(255, 255, 255, 0.25);
    font-weight: 700;
  }

  .nuoyis_body_right {
    flex: 1;
    min-height: 0;
    max-width: none;
    height: auto;
    border-radius: 12px;
  }
}
</style>
