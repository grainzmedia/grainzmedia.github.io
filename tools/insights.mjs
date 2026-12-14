// Insights articles, shared by build.mjs (static pages) and build-wp.mjs (seed posts for WordPress).
// Each article is src/insights/<slug>.html: a JSON front-matter comment, then the body paragraphs.
//   order     position on the Insights page (1 = first)
//   category  "retail" | "performance"
//   image     photo name in tools/photos (see README → Adding a photo)
//   excerpt   text on the Insights card
//   cta       closing line, linked to the contact form
//   sources   optional, shown in italics under the article
// The WordPress theme renders the same markup in template-parts/insight-card.php and single.php — keep them in step.
import { readFileSync, readdirSync, existsSync } from 'node:fs';
import { join } from 'node:path';
import { esc, picture } from './picture.mjs';

export const CATEGORIES = {
  retail: { label: 'Retail Media', contact: 'Retail Media' },
  performance: { label: 'Performance Marketing', contact: 'Performance Marketing' },
};

export function loadInsights(root) {
  const dir = join(root, 'src/insights');
  if (!existsSync(dir)) return [];
  return readdirSync(dir).filter(f => f.endsWith('.html')).map(file => {
    const raw = readFileSync(join(dir, file), 'utf8');
    const m = raw.match(/^<!--\s*(\{[\s\S]*?\})\s*-->\s*/);
    if (!m) throw new Error(`src/insights/${file}: missing front-matter comment`);
    const meta = JSON.parse(m[1]);
    if (!CATEGORIES[meta.category]) throw new Error(`src/insights/${file}: unknown category "${meta.category}"`);
    for (const k of ['title', 'image', 'excerpt', 'cta']) if (!meta[k]) throw new Error(`src/insights/${file}: missing "${k}"`);
    return { slug: file.replace(/\.html$/, ''), ...meta, body: raw.slice(m[0].length).trim() };
  }).sort((a, b) => (a.order ?? 99) - (b.order ?? 99) || a.slug.localeCompare(b.slug));
}

/** Article body plus the sources line — the post content in WordPress. */
export const articleContent = a =>
  a.body + (a.sources ? `\n<p class="article-sources"><em>Sources: ${esc(a.sources)}</em></p>` : '');

/** Every third card (1st, 4th, 7th…) is the wide card with a photo; the others are text cards in pairs. */
export const isFeature = i => i % 3 === 0;

const plus = '<svg class="insight-card-plus" viewBox="0 0 16 16" aria-hidden="true"><path d="M8 2v12M2 8h12"/></svg>';
export const arrow = '<svg class="arrow-icon" viewBox="0 0 28 16" aria-hidden="true"><path d="M0 8h25M18 1.5 25.5 8 18 14.5"/></svg>';

export function insightCard(a, i, manifest) {
  const feature = isFeature(i);
  const media = feature
    ? `\n  <div class="insight-card-media">${picture(`name="${a.image}" alt="" sizes="(min-width: 721px) 40vw, 92vw"`, manifest)}</div>`
    : '';
  return `<article class="insight-card${feature ? ' insight-card--feature' : ''} reveal">${media}
  <div class="insight-card-body">
    <p class="kicker">${CATEGORIES[a.category].label}</p>
    <h2 class="insight-card-title"><a href="${a.slug}.html">${esc(a.title)}</a></h2>
    <p class="insight-card-excerpt">${esc(a.excerpt)}</p>
    <p class="insight-card-more" aria-hidden="true"><span>Read insight</span>${plus}</p>
  </div>
</article>`;
}

/** Other articles for "More like this": same category first, then the rest, in Insights order. */
export const relatedInsights = (a, all, max = 6) =>
  [...all.filter(b => b.slug !== a.slug && b.category === a.category), ...all.filter(b => b.category !== a.category)].slice(0, max);

const chevron = d => `<svg viewBox="0 0 16 16" aria-hidden="true"><path d="${d}"/></svg>`;

/** Horizontal rail of cards under an article. Same markup as template-parts/related.php (WordPress). */
export function relatedSection(items, manifest) {
  if (!items.length) return '';
  const cards = items.map(b => `      <li class="related-item">
        <article class="related-card">
          <div class="related-card-media">${picture(`name="${b.image}" alt="" sizes="(min-width: 1100px) 30vw, (min-width: 721px) 45vw, 80vw"`, manifest)}</div>
          <div class="related-card-body">
            <p class="kicker">${CATEGORIES[b.category].label}</p>
            <h3 class="related-card-title"><a href="${b.slug}.html">${esc(b.title)}</a></h3>
            <p class="insight-card-more" aria-hidden="true"><span>Read insight</span>${plus}</p>
          </div>
        </article>
      </li>`).join('\n');
  return `<section class="container related" aria-labelledby="related-title" data-rail>
      <div class="related-head">
        <h2 class="related-title" id="related-title">More like this</h2>
        <div class="related-nav">
          <button class="related-btn" type="button" data-rail-prev aria-label="Previous articles">${chevron('M10 2.5 4.5 8l5.5 5.5')}</button>
          <button class="related-btn" type="button" data-rail-next aria-label="Next articles">${chevron('M6 2.5 11.5 8 6 13.5')}</button>
        </div>
      </div>
      <ul class="related-track" data-rail-track>
${cards}
      </ul>
    </section>`;
}

export function articlePage(a, manifest, all = []) {
  const cat = CATEGORIES[a.category];
  return `<main id="main">
  <div class="page-body">
    <article class="article">
      <header class="container article-head reveal">
        <p class="kicker"><a href="insights.html" data-insights-back>${cat.label}</a></p>
        <h1 class="article-title">${esc(a.title)}</h1>
      </header>
      <div class="container article-media">${picture(`name="${a.image}" class="article-img" alt="${esc(a.imageAlt || '')}" eager sizes="(min-width: 1440px) 1376px, 92vw"`, manifest)}</div>
      <div class="container article-body reveal">
        <div class="article-text">
${articleContent(a).split('\n').map(l => `          ${l}`).join('\n')}
        </div>
        <p class="article-cta"><a href="contact.html?type=${encodeURIComponent(cat.contact)}">${esc(a.cta)}${arrow}</a></p>
      </div>
    </article>
    <nav class="container article-back" aria-label="Insights"><a class="underline" href="insights.html" data-insights-back>All insights</a></nav>
    ${relatedSection(relatedInsights(a, all), manifest)}
    <div class="article-end"><div class="dome"></div></div>
  </div>
</main>`;
}
