import assert from "node:assert/strict";
import { spawnSync } from "node:child_process";
import { readFileSync } from "node:fs";
import { fileURLToPath } from "node:url";
import test from "node:test";

const theme = new URL("../", import.meta.url);
const source = (path) => readFileSync(new URL(path, theme), "utf8");

test("native front page displays editor content without the default theme banner", () => {
  const template = source("templates/front-page.html");
  assert.doesNotMatch(template, /Independent by design|sf-shell-hero|wp:site-title|wp:site-tagline/);
  assert.match(template, /wp:post-content/);
  assert.match(template, /wp:template-part \{"slug":"header"/);
  assert.match(template, /wp:template-part \{"slug":"footer"/);
});

test("native content templates allow full-width post content without widening ordinary blocks", () => {
  for (const name of ["page", "single", "front-page", "single-community_post"]) {
    const template = source(`templates/${name}.html`);
    assert.match(template, /<main class="wp-block-group alignfull sf-shell-main/);
    const stack = [];
    let found = false;
    for (const match of template.matchAll(/<!--\s+(\/?)wp:([\w-]+)(?:\s+(\{.*?\}))?\s*(\/?)-->/g)) {
      const [, closing, block, raw, selfClosing] = match;
      if (closing) {
        assert.equal(stack.pop()?.name, block, `${name}: balanced block ${block}`);
      } else {
        const attrs = raw ? JSON.parse(raw) : {};
        if (block === "post-content") {
          found = true;
          assert.equal(attrs.align, "full", `${name}: full-width content wrapper`);
          assert.equal(attrs.layout?.type, "constrained", `${name}: retain normal content widths`);
          assert.ok(!stack.some((parent) => parent.attrs.align === "wide"), `${name}: no wide ancestor constrains content`);
        }
        if (!selfClosing) stack.push({ name: block, attrs });
      }
    }
    assert.ok(found, `${name}: post content exists`);
    assert.equal(stack.length, 0, `${name}: balanced template blocks`);
  }
  const settings = JSON.parse(source("theme.json"));
  assert.equal(settings.settings.layout.contentSize, "720px");
  assert.equal(settings.settings.layout.wideSize, "1200px");
  assert.equal(settings.settings.useRootPaddingAwareAlignments, true);
});

test("preview post content uses the configured width for normal and wide blocks", () => {
  const preview = source("inc/backend-preview.php");
  assert.match(preview, /\.fc-backend-preview \.wp-block-post-content\{--wp--style--global--content-size:var\(--funky-content-max-width\);--wp--style--global--wide-size:var\(--funky-content-max-width\)/);
  assert.match(preview, /\.fc-backend-preview \.wp-block-group\.alignwide\{max-width:var\(--funky-content-max-width\)/);
  assert.match(preview, /\.wp-block-post-content\.alignfull>\.wp-block-group\.alignfull\{max-width:none;width:100%;\}/);
  assert.match(source("assets/css/theme-source.css"), /\.wp-block-post-content\.alignfull > \.wp-block-group\.alignfull\s*\{\s*max-width: none;\s*width: 100%;/);
});

test("native full-width shortcode runtime", (context) => {
  const result = spawnSync(process.env.PHP_BINARY || "php", [fileURLToPath(new URL("./native-fullwidth.test.php", import.meta.url))], { encoding: "utf8" });
  if (result.error?.code === "ENOENT") {
    context.skip("PHP is unavailable; set PHP_BINARY to run native behavior assertions.");
    return;
  }
  assert.ifError(result.error);
  assert.equal(result.status, 0, `${result.stdout}\n${result.stderr}`);
});
