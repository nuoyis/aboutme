<template>
  <div class="header">
    <div class="nuoyis_header_left">
      <span class="nuoyis_header_left_text">诺依阁的个人简介</span>
    </div>
    <div class="nuoyis_header_right">
        <span>
            <a title="播放/暂停音乐" id="Btn"><img src="https://p3.music.126.net/tBTNafgjNnTL1KlZMt7lVA==/18885211718935735.jpg"/></a>
        </span>
        <span>
            <a title="bilibili" target="_blank" href="https://space.bilibili.com/476800638"><img src="https://www.bilibili.com/favicon.ico?v=1"/></a>
        </span>
        <span>
            <a title="blog" target="_blank" href="https://blog.nuoyis.net/"><img src="https://static.nuoyis.net/private/aboutme/main/images/images.ico"/></a>
        </span>
        <span>
            <a title="联系站长" target="_blank" href="https://www.nuoyis.net"><img src="https://q.qlogo.cn/headimg_dl?dst_uin=914205978&spec=640&img_type=jpg"/></a>
      </span>
    </div>
    <!-- 手机版抽屉按钮 -->
    <div class="header-drawer-toggle" @click="drawerOpen = !drawerOpen">
      <span></span><span></span><span></span>
    </div>
    <!-- 抽屉遮罩 -->
    <div class="drawer-overlay" :class="{ 'drawer-overlay--show': drawerOpen }" @click="drawerOpen = false"></div>
    <!-- 抽屉面板 -->
    <div class="drawer-panel" :class="{ 'drawer-panel--open': drawerOpen }">
      <a title="播放/暂停音乐" @click="drawerOpen = false"><img src="https://p3.music.126.net/tBTNafgjNnTL1KlZMt7lVA==/18885211718935735.jpg"/><span>播放/暂停音乐</span></a>
      <a title="bilibili" target="_blank" href="https://space.bilibili.com/476800638" @click="drawerOpen = false"><img src="https://www.bilibili.com/favicon.ico?v=1"/><span>bilibili</span></a>
      <a title="blog" target="_blank" href="https://blog.nuoyis.net/" @click="drawerOpen = false"><img src="https://static.nuoyis.net/private/aboutme/main/images/images.ico"/><span>blog</span></a>
      <a title="联系站长" target="_blank" href="https://www.nuoyis.net" @click="drawerOpen = false"><img src="https://q.qlogo.cn/headimg_dl?dst_uin=914205978&spec=640&img_type=jpg"/><span>联系站长</span></a>
    </div>
  </div>
</template>

<script setup>
import { ref } from "vue";
const drawerOpen = ref(false);
</script>

<style scoped>
  .header::after {
    content: "";
    display: table;
    clear: both;
  }

  header{
    height: calc(8vh);
    width: calc(100vw);
  }

  .nuoyis_header_left_text {
    margin-left: 1px;
    font-size: 21px;
    padding-bottom: 10px;
  }

  .nuoyis_header_left,.nuoyis_header_right{
    margin: calc(3vh) calc(2vh) calc(2vh) calc(2vh)
  }

  .nuoyis_header_left{
    float:left;
    margin-left: calc(2vw);
  }

  .nuoyis_header_right{
    float:right;
    margin-right: calc(2vw);
  }
  .nuoyis_header_right span{
    padding: calc(0.5vw);
  }

  #Btn{
    text-decoration: none;
  }

  .nuoyis_header_right img{
    width: 30px;
    height: 30px;
    border-radius: 50%;
    transition: all 2.0s;
  }

  .nuoyis_header_right img:hover{
    transform: rotate(360deg);
    box-shadow: 0 0 10px #fff;
    -webkit-box-shadow: 0 0 19px #fff;
    -ms-transform:rotate(360deg); 	/* IE 9 */
    -moz-transform:rotate(360deg); 	/* Firefox */
    -webkit-transform:rotate(360deg); /* Safari å'Œ Chrome */
    -o-transform:rotate(360deg); 	/* Opera */
    filter:progid:DXImageTransform.Microsoft.BasicImage(rotation=3);
  }

/* ========== 抽屉 ========== */
.header-drawer-toggle {
  display: none;
  position: fixed;
  top: 12px;
  right: 12px;
  z-index: 1001;
  width: 40px;
  height: 40px;
  cursor: pointer;
  flex-direction: column;
  justify-content: center;
  align-items: center;
  gap: 5px;
  background: rgba(255, 255, 255, 0.15);
  backdrop-filter: blur(6px);
  -webkit-backdrop-filter: blur(6px);
  border-radius: 50%;
}
.header-drawer-toggle span {
  display: block;
  width: 20px;
  height: 3px;
  background: #fff;
  border-radius: 2px;
}

.drawer-overlay {
  position: fixed;
  inset: 0;
  z-index: 998;
  background: rgba(0, 0, 0, 0.4);
  opacity: 0;
  pointer-events: none;
  transition: opacity 0.3s;
}
.drawer-overlay--show {
  opacity: 1;
  pointer-events: auto;
}

.drawer-panel {
  position: fixed;
  top: 0;
  right: 0;
  bottom: 0;
  width: 240px;
  z-index: 999;
  background: rgba(255, 255, 255, 0.08);
  backdrop-filter: blur(24px);
  -webkit-backdrop-filter: blur(24px);
  border-radius: 16px 0 0 16px;
  transform: translateX(100%);
  transition: transform 0.3s ease;
  padding-top: 60px;
  display: flex;
  flex-direction: column;
  gap: 4px;
}
.drawer-panel--open {
  transform: translateX(0);
}
.drawer-panel a {
  display: flex;
  align-items: center;
  gap: 14px;
  padding: 14px 24px;
  color: #fff;
  text-decoration: none;
  font-size: 16px;
  transition: background 0.2s;
}
.drawer-panel a:hover {
  background: rgba(255, 255, 255, 0.1);
}
.drawer-panel a img {
  width: 32px;
  height: 32px;
  border-radius: 50%;
  flex-shrink: 0;
}

/* ========== 手机版 ========== */
@media (max-width: 800px) {
  .header-drawer-toggle {
    display: flex;
  }

  .nuoyis_header_right {
    visibility: hidden;
  }
}
</style>