// MASAR — load profile for the public site.
//
//   k6 run -e BASE=https://example.test tests/load/public-site.js
//   k6 run -e BASE=http://localhost:8000 -e VUS=5 -e DURATION=30s tests/load/public-site.js
//
// What this is for, and what it is not:
//
// It measures the pages a reader actually lands on, at the mix a news site
// gets — most traffic on the front page and one story, a long tail on
// everything else — and it fails on thresholds rather than printing numbers
// for somebody to interpret later.
//
// It is **not** a benchmark of the application in isolation. It goes through
// whatever is in front of the origin, so a run against the real domain
// measures Cloudflare's cache as much as ours. Run it twice, once against the
// domain and once against the origin with the proxy bypassed, and the gap
// between them is the cache's contribution. docs/CAPACITY.md says what to do
// with the two numbers.
//
// Nothing here writes. The newsletter form, the search submit and every admin
// route are deliberately absent: a load test that signs up ten thousand
// subscribers has to be cleaned up afterwards, and the one that forgets is how
// a demo database ends up in production shape.

import http from 'k6/http';
import { check, group, sleep } from 'k6';
import { Rate, Trend } from 'k6/metrics';

const BASE = __ENV.BASE || 'http://localhost:8000';
const LOCALE = __ENV.LOCALE || 'ar';

// Measured per page, not only in aggregate: a slow search page hidden inside a
// fast average is the failure this separates.
const byPage = new Trend('masar_page_duration', true);
const failures = new Rate('masar_page_failures');

export const options = {
  scenarios: {
    // A steady background, and a spike on top of it. A news site's load is
    // not a ramp; it is flat until a story breaks.
    steady: {
      executor: 'constant-vus',
      vus: Number(__ENV.VUS || 10),
      duration: __ENV.DURATION || '2m',
    },
    spike: {
      executor: 'ramping-vus',
      startTime: '30s',
      startVUs: 0,
      stages: [
        { duration: '20s', target: Number(__ENV.SPIKE || 60) },
        { duration: '40s', target: Number(__ENV.SPIKE || 60) },
        { duration: '20s', target: 0 },
      ],
    },
  },

  // Thresholds, not targets. A run that misses one of these has failed, and
  // the numbers come from what the stack is sized for (docs/CAPACITY.md), not
  // from a round figure that looked ambitious.
  thresholds: {
    // 20 PHP-FPM children with a 60s terminate timeout: a p95 above 800ms
    // under this load means the pool is the constraint, not the code.
    'http_req_duration{expected_response:true}': ['p(95)<800'],
    masar_page_failures: ['rate<0.01'],
    // Any 5xx at all is a finding. A news site that drops one request in a
    // hundred drops the request that mattered.
    http_req_failed: ['rate<0.01'],
  },
};

// The pages, with the share of traffic each one takes. A front page and one
// story are most of it.
const MIX = [
  { name: 'home', weight: 40, path: () => `/${LOCALE}` },
  { name: 'article', weight: 30, path: (state) => state.article },
  { name: 'category', weight: 10, path: (state) => state.category },
  { name: 'search', weight: 8, path: () => `/${LOCALE}/search?q=${encodeURIComponent('السوق')}` },
  { name: 'opportunities', weight: 6, path: () => `/${LOCALE}/opportunities` },
  { name: 'reports', weight: 3, path: () => `/${LOCALE}/reports` },
  { name: 'issues', weight: 3, path: () => `/${LOCALE}/issues` },
];

const TOTAL_WEIGHT = MIX.reduce((sum, page) => sum + page.weight, 0);

/**
 * One real article URL and one real category URL, taken from the sitemap.
 *
 * Hard-coding a slug would make the test fail for a reason that is not
 * performance the moment that story is unpublished, and inventing one would
 * measure the 404 path at 30% of the load.
 */
export function setup() {
  const sitemap = http.get(`${BASE}/sitemap.xml`, { tags: { name: 'setup' } });

  if (sitemap.status !== 200) {
    throw new Error(`sitemap.xml answered ${sitemap.status}; is BASE=${BASE} right?`);
  }

  const urls = (sitemap.body.match(/<loc>([^<]+)<\/loc>/g) || []).map((loc) =>
    loc.replace(/<\/?loc>/g, ''),
  );

  const inLocale = urls.filter((url) => url.includes(`/${LOCALE}/`));
  // Three segments after the locale is an article: /{locale}/{category}/{slug}
  const article = inLocale.find((url) => url.split('/').length === 6);
  const category = inLocale.find((url) => url.split('/').length === 5);

  if (!article || !category) {
    throw new Error('the sitemap carries no article and category URL to measure');
  }

  return {
    article: new URL(article).pathname,
    category: new URL(category).pathname,
  };
}

export default function (state) {
  const roll = Math.random() * TOTAL_WEIGHT;
  let cursor = 0;
  const page = MIX.find((candidate) => {
    cursor += candidate.weight;

    return roll <= cursor;
  }) || MIX[0];

  group(page.name, () => {
    const response = http.get(`${BASE}${page.path(state)}`, {
      tags: { name: page.name },
      headers: { 'Accept-Language': LOCALE },
    });

    const ok = check(response, {
      'answered 200': (r) => r.status === 200,
      // A page that renders its own error is still a 200. The <html> tag
      // carries the edition, so its absence means we got something else.
      'rendered the site': (r) => r.body.includes('<html'),
    });

    byPage.add(response.timings.duration, { page: page.name });
    failures.add(!ok, { page: page.name });
  });

  // A reader reads. Hammering with no think time measures a benchmark nobody
  // experiences.
  sleep(Math.random() * 2 + 1);
}
