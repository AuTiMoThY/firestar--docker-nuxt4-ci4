/**
 * 僅用於讓 Nitro 的 Node File Tracer 把 entities 納入 .output/server/node_modules。
 * Vue 的 @vue/compiler-core 在 SSR 時會 require('entities/decode')，此 import 確保
 * 建置時 entities 會被複製到輸出，部署後無需在伺服器上額外安裝任何套件。
 * @see https://nuxt.com/docs/4.x/getting-started/deployment
 */
import "entities/decode";

export default defineNitroPlugin(() => {
  // 無需邏輯，僅為依賴追蹤
});
