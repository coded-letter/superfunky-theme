import assert from "node:assert/strict";
import { spawnSync } from "node:child_process";
import { readFileSync } from "node:fs";
import { fileURLToPath } from "node:url";
import test from "node:test";

test("native templates expose scoped navigation replacement points", () => {
  for (const [part, shortcode] of [["header", "header"], ["footer", "footer"]]) {
    const source = readFileSync(new URL(`../parts/${part}.html`, import.meta.url), "utf8");
    assert.ok(source.includes(shortcode === "header" ? "sf-shell-navigation" : "sf-shell-footer__navigation"));
    assert.match(source, /<!-- wp:navigation /);
  }
});

test("compiled CSS retains PHP-rendered menu and footer layout styles", () => {
  const css = readFileSync(new URL("../assets/dist/theme.css", import.meta.url), "utf8");
  for (const selector of [
    ".fc-native-menu-row",
    ".fc-native-menu-description",
    ".fc-native-navigation--header",
    ".fc-native-navigation--mobile",
    ".fc-native-submenu .fc-native-submenu",
    ".fc-native-mega",
    ".fc-native-footer--accordion-single",
    ...[1, 2, 3, 5, 6, 7].map((columns) => `.fc-native-footer--grid-${columns}`),
  ]) {
    assert.ok(css.includes(selector), `missing compiled selector ${selector}`);
  }
});

test("native menu PHP runtime", (context) => {
  const result = spawnSync(process.env.PHP_BINARY || "php", [fileURLToPath(new URL("./native-navigation.test.php", import.meta.url))], { encoding: "utf8" });
  if (result.error?.code === "ENOENT") {
    context.skip("PHP is unavailable; set PHP_BINARY to run native behavior assertions.");
    return;
  }
  assert.ifError(result.error);
  assert.equal(result.status, 0, `${result.stdout}\n${result.stderr}`);
});
