/**
 * 建置完成後將 entities 複製到 .output/server/node_modules/entities，
 * 確保 Vue 的 @vue/compiler-core 在 SSR 時 require('entities/decode') 能解析。
 * 執行時請在 frontend 目錄下（即 package.json 所在目錄）。
 */
import path from "path";
import fs from "fs";
import { fileURLToPath } from "url";

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const root = process.cwd();

// 解析 entities 實際路徑（pnpm 可能是 symlink）
let entitiesPath = path.join(root, "node_modules", "entities");
if (!fs.existsSync(entitiesPath)) {
  const pnpmGlob = path.join(root, "node_modules", ".pnpm");
  if (fs.existsSync(pnpmGlob)) {
    const dirs = fs.readdirSync(pnpmGlob);
    const entitiesDir = dirs.find((d) => d.startsWith("entities@"));
    if (entitiesDir) {
      entitiesPath = path.join(pnpmGlob, entitiesDir, "node_modules", "entities");
    }
  }
}
if (!fs.existsSync(entitiesPath)) {
  console.error("[copy-entities] entities 未找到，請先執行 pnpm install");
  process.exit(1);
}
entitiesPath = fs.realpathSync(entitiesPath);

const targetDir = path.join(root, ".output", "server", "node_modules");
const targetPath = path.join(targetDir, "entities");

if (!fs.existsSync(path.join(root, ".output", "server"))) {
  console.error("[copy-entities] .output/server 不存在，請先執行 nuxt build");
  process.exit(1);
}

fs.mkdirSync(targetDir, { recursive: true });
if (fs.existsSync(targetPath)) {
  fs.rmSync(targetPath, { recursive: true });
}
fs.cpSync(entitiesPath, targetPath, { recursive: true });

// entities@4.x 的 exports 只有 ./lib/decode.js，沒有 ./decode，但 Vue 會 require('entities/decode')
// 補上 ./decode 讓 Node 的 package exports 能解析
const pkgPath = path.join(targetPath, "package.json");
if (fs.existsSync(pkgPath)) {
  const pkg = JSON.parse(fs.readFileSync(pkgPath, "utf8"));
  if (pkg.exports && typeof pkg.exports === "object" && !pkg.exports["./decode"]) {
    const libDecode = pkg.exports["./lib/decode.js"];
    if (libDecode) {
      pkg.exports["./decode"] = libDecode;
      fs.writeFileSync(pkgPath, JSON.stringify(pkg, null, 2), "utf8");
      console.log("[copy-entities] 已補上 package.json exports['./decode']");
    }
  }
}
console.log("[copy-entities] 已複製 entities 至 .output/server/node_modules/entities");
