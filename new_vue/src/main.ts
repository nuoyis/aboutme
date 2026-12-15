import { createApp } from 'vue'
import App from './App.vue'
import './assets/main.css'

const app = createApp(App)
app.mount('#nuoyis_aboutme')

// 站点装饰脚本（jQuery / 鱼群 / 樱花 / Live2D 看板娘）全部随项目自托管，
// 放在 public/static 下；按 BASE_URL 拼路径，支持部署在任意子目录。
const base: string = import.meta.env.BASE_URL

function loadScript(src: string): Promise<void> {
  return new Promise((resolve, reject) => {
    const script = document.createElement('script')
    script.src = src
    script.async = false
    script.onload = () => resolve()
    script.onerror = () => reject(new Error(`静态资源加载失败: ${src}`))
    document.body.appendChild(script)
  })
}

// fish.js 依赖全局 jQuery，必须按顺序加载
void loadScript(`${base}static/js/jquery.min.js`)
  .then(() => loadScript(`${base}static/js/fish.js`))
  .then(() => loadScript(`${base}static/js/hua.js`))
  .then(() => loadScript(`${base}static/live2d/autoload.js`))
  .catch((error: unknown) => {
    console.warn(error)
  })