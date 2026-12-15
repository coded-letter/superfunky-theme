import assert from "node:assert/strict";
import { spawnSync } from "node:child_process";
import { readFileSync } from "node:fs";
import test from "node:test";
import { runInNewContext } from "node:vm";

const source = readFileSync(new URL("../inc/frontend-theme.php", import.meta.url), "utf8");
const script = source.match(/echo "<script>(.*?)<\/script>\\n";/)?.[1];

test("native deferred styles activate on load or timeout", () => {
  assert.ok(script, "deferred style activation script exists");
  for (const trigger of ["load", "timeout"]) {
    const style = { media: "print" };
    let timeout;
    let load;
    let cleared = false;
    runInNewContext(script, {
      document: { getElementById: () => style },
      window: { addEventListener: (event, callback) => { assert.equal(event, "load"); load = callback; } },
      setTimeout: (callback, delay) => { assert.equal(delay, 2_000); timeout = callback; return 42; },
      clearTimeout: (timer) => { assert.equal(timer, 42); cleared = true; },
    });
    assert.equal(style.media, "print");
    if (trigger === "load") load();
    else timeout();
    assert.equal(style.media, "all");
    assert.equal(cleared, trigger === "load");
  }
});

test("native custom CSS PHP runtime", (context) => {
  const php = process.env.PHP_BINARY || "php";
  const result = spawnSync(php, [new URL("./native-custom-css.test.php", import.meta.url).pathname], { encoding: "utf8" });
  if (result.error?.code === "ENOENT") {
    context.skip("PHP is unavailable; set PHP_BINARY to run native behavior assertions.");
    return;
  }
  assert.ifError(result.error);
  assert.equal(result.status, 0, `${result.stdout}\n${result.stderr}`);
});
