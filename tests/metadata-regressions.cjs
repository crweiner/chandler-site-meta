/* Read-only checks against a local copy of ChandlerWeiner.com. No forms are submitted. */
const assert = require('node:assert/strict');
const { chromium } = require('playwright');

const base = process.env.TEST_BASE_URL;
if (!base || !['localhost', '127.0.0.1'].includes(new URL(base).hostname)) {
  throw new Error('Set TEST_BASE_URL to a local copy of the site, such as http://localhost:8881.');
}
const origin = new URL(base).origin;
const cases = [
  ['homepage', '/'],
  ['About', '/about/'],
  ['Hello World', '/hello-world/', '2018-12-17T20:00:00+00:00'],
  ['WP Coffee Talk', '/wp-coffee-talk/', '2020-04-30T19:00:00+00:00'],
  ['category', '/category/wordpress/'],
  ['author', '/author/chandler-weiner/'],
];

(async () => {
  const browser = await chromium.launch({ headless: true });
  const context = await browser.newContext();
  const descriptions = [];
  const images = new Set();
  let failures = 0;
  let total = 0;
  try {
    for (const [name, pathname, published] of cases) {
      total++;
      const page = await context.newPage();
      try {
        const response = await page.goto(new URL(pathname, origin).href, { waitUntil: 'domcontentloaded' });
        assert.equal(response.status(), 200, 'Editorial page responds successfully');
        const meta = await page.evaluate(() => ({
          title: document.title,
          canonical: [...document.querySelectorAll('link[rel="canonical"]')].map(el => el.href),
          description: [...document.querySelectorAll('meta[name="description"]')].map(el => el.content),
          og: [...document.querySelectorAll('meta[property^="og:"]')].map(el => [el.getAttribute('property'), el.content]),
          twitter: [...document.querySelectorAll('meta[name^="twitter:"]')].map(el => [el.name, el.content]),
          jsonld: [...document.querySelectorAll('script[type="application/ld+json"]')].map(el => JSON.parse(el.textContent)),
        }));
        assert.deepEqual(meta.canonical, [new URL(pathname, origin).href], 'Exactly one same-page canonical');
        assert.equal(meta.description.length, 1, 'Exactly one description emitter');
        assert.ok(meta.description[0].length >= 40, 'Description carries useful page context');
        descriptions.push(meta.description[0]);
        const og = Object.fromEntries(meta.og);
        const twitter = Object.fromEntries(meta.twitter);
        for (const property of ['og:title', 'og:description', 'og:url', 'og:type', 'og:image', 'og:image:width', 'og:image:height', 'og:image:alt']) {
          assert.equal(meta.og.filter(([key]) => key === property).length, 1, `Exactly one ${property}`);
          assert.ok(og[property], `${property} is meaningful`);
        }
        assert.equal(og['og:title'], meta.title, 'Share title matches the editorial page title');
        assert.equal(og['og:description'], meta.description[0]);
        assert.equal(og['og:url'], meta.canonical[0]);
        assert.equal(new URL(og['og:image']).origin, origin, 'Share image uses the current site origin');
        assert.ok(Number(og['og:image:width']) >= 200 && Number(og['og:image:height']) >= 200, 'Share image has useful dimensions');
        assert.ok(['summary', 'summary_large_image'].includes(twitter['twitter:card']));
        assert.equal(twitter['twitter:title'], og['og:title']);
        assert.equal(twitter['twitter:description'], og['og:description']);
        assert.equal(twitter['twitter:image'], og['og:image']);
        assert.equal(twitter['twitter:image:alt'], og['og:image:alt']);
        // Jetpack's SEO module may print its own graph; check only this plugin's.
        const own = meta.jsonld.filter(item => (item['@graph'] || []).some(node => node['@id'] === `${origin}/#person`));
        assert.equal(own.length, 1, 'Exactly one graph from this plugin');
        const graph = own[0]['@graph'];
        const people = graph.filter(item => item['@type'] === 'Person');
        const websites = graph.filter(item => item['@type'] === 'WebSite');
        assert.equal(people.length, 1, 'One real author identity');
        assert.equal(people[0].name, 'Chandler Weiner');
        assert.equal(people[0]['@id'], `${origin}/#person`);
        assert.equal(websites.length, 1);
        assert.equal(websites[0].author['@id'], people[0]['@id']);
        const articles = graph.filter(item => item['@type'] === 'BlogPosting');
        assert.equal(articles.length, published ? 1 : 0, 'Only posts become BlogPosting entities');
        if (published) {
          assert.equal(og['og:type'], 'article');
          assert.equal(articles[0].author['@id'], people[0]['@id']);
          assert.equal(articles[0].mainEntityOfPage['@id'], meta.canonical[0]);
          assert.equal(new Date(articles[0].datePublished).toISOString(), new Date(published).toISOString(), 'Original publication date is preserved');
          assert.ok(!Number.isNaN(Date.parse(articles[0].dateModified)), 'Actual modification date is present');
        }
        images.add(og['og:image']);
        console.log('PASS', name, 'canonical, preview and truthful schema');
      } catch (error) {
        failures++;
        console.error('FAIL', name, error.message);
      } finally {
        await page.close();
      }
    }
    total++;
    if (descriptions.length === cases.length && new Set(descriptions).size === cases.length) {
      console.log('PASS editorial descriptions are distinct');
    } else {
      failures++;
      console.error('FAIL editorial descriptions are missing or repeated');
    }
    for (const pathname of ['/?s=stanza-no-matching-result', '/metadata-check-missing-page/']) {
      total++;
      const page = await context.newPage();
      try {
        await page.goto(new URL(pathname, origin).href, { waitUntil: 'domcontentloaded' });
        const values = await page.locator('link[rel="canonical"]').evaluateAll(es => es.map(e => e.href));
        assert.equal(values.length, 0, 'Search and missing pages do not canonicalize to an unrelated page');
        console.log('PASS', pathname, 'has no unrelated canonical');
      } catch (error) {
        failures++;
        console.error('FAIL', pathname, error.message);
      } finally {
        await page.close();
      }
    }
    for (const image of images) {
      total++;
      const response = await context.request.get(image);
      if (response.ok() && /image\//.test(response.headers()['content-type'] || '')) {
        console.log('PASS share image loads', new URL(image).pathname);
      } else {
        failures++;
        console.error('FAIL share image load', response.status(), new URL(image).pathname);
      }
    }
  } finally {
    await context.close();
    await browser.close();
  }
  console.log(`${total - failures}/${total} metadata checks passed.`);
  process.exitCode = failures ? 1 : 0;
})().catch(error => { console.error(error); process.exitCode = 1; });
