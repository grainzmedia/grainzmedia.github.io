#!/usr/bin/env node
// Zero-dependency static site builder.
//   node tools/build.mjs
// Combines src/partials/{head,header,footer}.html with each src/pages/*.html and writes the
// finished pages to the project root. Also writes sitemap.xml and robots.txt.
import { readFileSync, writeFileSync, readdirSync, existsSync } from 'node:fs';
import { createHash } from 'node:crypto';
import { join, dirname } from 'node:path';
import { fileURLToPath } from 'node:url';
import { esc, expandPictures } from './picture.mjs';
import { loadInsights, insightCard, articlePage } from './insights.mjs';

const root = join(dirname(fileURLToPath(import.meta.url)), '..');
const SITE = process.env.SITE_URL || 'https://www.grainzmedia.com';
const read = p => readFileSync(join(root, p), 'utf8');
const partial = n => read(`src/partials/${n}.html`);

const manifestPath = join(root, 'assets/img/photos/manifest.json');
const manifest = existsSync(manifestPath) ? JSON.parse(readFileSync(manifestPath, 'utf8')) : {};

// Cache-busting: append a short content hash to CSS/JS URLs so browsers never serve a stale copy after a rebuild.
const hashOf = p => createHash('md5').update(readFileSync(join(root, p))).digest('hex').slice(0, 8);
const assetVersions = { 'assets/css/style.css': hashOf('assets/css/style.css'), 'assets/js/main.js': hashOf('assets/js/main.js') };

const insights = loadInsights(root);
const pages = readdirSync(join(root, 'src/pages')).filter(f => f.endsWith('.html')).sort();
const urls = [];

function writePage(meta, body, src) {
  body = expandPictures(body, manifest);
  const out = meta.out || src;
  const canonicalPath = out === 'index.html' ? '' : out;
  const preload = meta.preload
    ? `<link rel="preload" as="image" type="image/webp" fetchpriority="high" imagesrcset="${manifest[meta.preload].widths.map(w => `assets/img/photos/${meta.preload}-${w}.webp ${w}w`).join(', ')}" imagesizes="${meta.preloadSizes || '100vw'}">`
    : '';

  let head = partial('head')
    .replaceAll('{{title}}', esc(meta.title))
    .replaceAll('{{description}}', esc(meta.description))
    .replaceAll('{{site}}', SITE)
    .replaceAll('{{canonicalPath}}', canonicalPath)
    .replaceAll('{{bodyClass}}', meta.bodyClass || '')
    .replace('{{preload}}', preload);

  let header = partial('header');
  if (meta.nav) {
    header = header.replace(new RegExp(`<a href="([^"]+)" data-nav="${meta.nav}"`), '<a href="$1" data-nav="' + meta.nav + '" aria-current="page"');
  }
  header = header.replace(/ data-nav="\w+"/g, '');

  let html = `${head}\n${header}\n${body.trim()}\n\n${partial('footer')}`;
  for (const [path, v] of Object.entries(assetVersions)) html = html.replaceAll(`"${path}"`, `"${path}?v=${v}"`);
  writeFileSync(join(root, out), html);
  if (!meta.noindex) urls.push(canonicalPath);
  console.log('built', out);
}

for (const file of pages) {
  const raw = read(`src/pages/${file}`);
  const m = raw.match(/^<!--\s*(\{[\s\S]*?\})\s*-->\s*/);
  if (!m) throw new Error(`${file}: missing front-matter comment`);
  const body = raw.slice(m[0].length)
    .replace('{{insights}}', () => insights.map((a, i) => insightCard(a, i, manifest)).join('\n'));
  writePage(JSON.parse(m[1]), body, file);
}

// One page per Insights article: src/insights/<slug>.html → <slug>.html
for (const a of insights) {
  if (pages.includes(`${a.slug}.html`)) throw new Error(`src/insights/${a.slug}.html clashes with src/pages/${a.slug}.html`);
  writePage({
    out: `${a.slug}.html`, nav: 'insights', bodyClass: 'page-article',
    title: `${a.title} — GrainzMedia Insights`, description: a.excerpt,
    preload: a.image, preloadSizes: '(min-width: 1440px) 1376px, 92vw',
  }, articlePage(a, manifest, insights), `${a.slug}.html`);
}

const today = new Date().toISOString().slice(0, 10);
writeFileSync(join(root, 'sitemap.xml'),
  `<?xml version="1.0" encoding="UTF-8"?>\n<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">\n` +
  urls.map(u => `  <url><loc>${SITE}/${u}</loc><lastmod>${today}</lastmod></url>`).join('\n') + '\n</urlset>\n');
writeFileSync(join(root, 'robots.txt'), `User-agent: *\nAllow: /\n\nSitemap: ${SITE}/sitemap.xml\n`);
console.log('built sitemap.xml, robots.txt');
