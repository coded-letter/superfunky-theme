import assert from "node:assert/strict";
import { spawnSync } from "node:child_process";
import { fileURLToPath } from "node:url";
import test from "node:test";

test("authorized preview content script policy", (context) => {
  const result = spawnSync(process.env.PHP_BINARY || "php", [fileURLToPath(new URL("./preview-content-scripts.test.php", import.meta.url))], { encoding: "utf8" });
  if (result.error?.code === "ENOENT") {
    context.skip("PHP is unavailable; set PHP_BINARY to run native behavior assertions.");
    return;
  }
  assert.ifError(result.error);
  assert.equal(result.status, 0, `${result.stdout}\n${result.stderr}`);
});
