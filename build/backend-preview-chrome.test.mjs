import assert from "node:assert/strict";
import { spawnSync } from "node:child_process";
import { readFileSync } from "node:fs";
import { fileURLToPath } from "node:url";
import test from "node:test";

test("headless preview chrome uses compiled styles without duplicate preview bars", () => {
  const css = readFileSync(new URL("../assets/dist/theme.css", import.meta.url), "utf8");
  const preview = readFileSync(new URL("../inc/backend-preview.php", import.meta.url), "utf8");
  const chrome = readFileSync(new URL("../inc/backend-preview-chrome.php", import.meta.url), "utf8");
  for (const selector of [".fc-preview-header", ".fc-preview-footer", ".fc-preview-brand", ".fc-native-navigation--mobile"]) {
    assert.ok(css.includes(selector), `missing compiled selector ${selector}`);
  }
  assert.doesNotMatch(preview, /fc-backend-preview-bar|backend_preview_render_header|backend_preview_render_footer/);
  assert.match(chrome, /funkycommerce_is_headless_mode\(\)/);
  assert.match(chrome, /funkycommerce_backend_preview_active\(\)/);
  assert.match(chrome, /funkycommerce-backend-preview-tailwind/);
});

test("headless preview chrome PHP behavior", (context) => {
  const result = spawnSync(process.env.PHP_BINARY || "php", [fileURLToPath(new URL("./backend-preview-chrome.test.php", import.meta.url))], { encoding: "utf8" });
  if (result.error?.code === "ENOENT") {
    context.skip("PHP is unavailable; set PHP_BINARY to run preview behavior assertions.");
    return;
  }
  assert.ifError(result.error);
  assert.equal(result.status, 0, `${result.stdout}\n${result.stderr}`);
});
