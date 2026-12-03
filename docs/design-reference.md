# Design reference and page inventory

Reference: the supplied desktop and mobile screenshots in `design-references/` and the verified homepage description for https://buyasone.base44.app/. The homepage has been reviewed against the desktop reference; other screens require a walkthrough or demo access.

| Page or flow | Review status | Implementation |
| --- | --- | --- |
| Homepage | Reviewed (desktop and mobile screenshots) | Milestone 1A |
| Browse Offers | Reviewed (desktop and mobile screenshots) | `/offers` |
| Offer details | Reviewed (desktop and mobile screenshots) | `/offers/{slug}` |
| Sign in | Base44 reference pending | `/login` |
| Registration | Reviewed against supplied desktop and mobile images | `/register` |
| Vendor onboarding | Pending review | Dashboard shell only |
| Signed-in buyer and vendor dashboards | Reference pending | Minimal protected shells |
| Administrative screens | Pending review | Not implemented |
| Company, contact, careers and social destinations | Pending review | Not implemented |

The public layout uses a white header, orange-to-amber hero, offer grids, three-step explanation, closing gradient call to action and footer. Offer cards use local sample data with naira prices; images are remote sample photos. The prototype statistics are omitted. Sign-in and registration are available; vendor onboarding remains a dashboard shell. Homepage actions lead to existing sections instead. The mobile layout stacks sections, uses two card columns and a collapsible menu.

Internal links to existing pages in shared components retain normal `href` values and use Livewire 4 `wire:navigate`; same-page section links, external links and downloads use normal browser navigation. The mobile menu closes on link selection and on `livewire:navigating`. Active page navigation must follow the current route as more pages are added. For Milestone 1A, check the homepage and its section links. Once Browse Offers and offer details exist, verify Home → Browse Offers → Offer Details, Back and Forward, direct URL entry, active states and mobile menu behavior. Record new routes, forms, responsive layouts, loading, validation, error states and role permissions during future reviews.

The desktop reference uses product photography and actions for screens not yet implemented; sample photos, section-link actions and the missing statistics strip are deliberate differences. The mobile reference also includes links to unfinished screens and a statistics strip; these remain omitted. The local hero uses section actions and sample imagery, and its two-column cards show full offer names rather than truncating them.


## Milestone 1A verification

On 2026-12-03, Chrome was checked at a 390 x 844 CSS-pixel viewport against the supplied closed and open mobile menu screenshots. The header, stacked hero actions and two-column offer grid were compared; the local hero and menu contain only available section links. The menu opened and closed, and selecting How it Works closed it and positioned that section 24 px from the viewport top. Document width and scroll width were both 390 px. A fresh 1853 x 1200 desktop viewport capture after the content-width adjustment was compared with the desktop reference. Captures are local, ignored artifacts under storage/app.

Manual follow-up: review the complete page on a physical mobile device and assess remote image availability; the browser captures cover viewports rather than a complete full-page visual comparison. Once offer pages exist, perform the navigation history and direct-entry checks described above.


## Milestone 1B

Routes: / is Home, /offers is Browse Offers, and /offers/{slug} is an offer detail; unknown slugs return 404. Home, browse and detail use the same local sample data. Browse supports a search, category chips and price sorting, including an empty result state. The progress bar counts funded units toward the quantity target; all progress is illustrative sample data. No purchase or settlement functionality is implemented.

Desktop and 390 px mobile viewport captures were compared with the supplied browse and detail screenshots. The layout retains the reference's offer grid and two-column or stacked detail arrangement. Intentional differences include naira prices, local sample products and images, an explicit sort control and search button, wrapping category chips on mobile, full product names, and sample funded-unit progress rather than the prototype's joined-buyer count. Start and Join actions are omitted until group buying exists. Remote sample images did not load in some desktop captures, although they loaded in mobile captures; confirm availability in a normal browser and replace them with suitable local assets later.

Chrome verified Home → Browse → Details without a full document reload, Back and Forward, direct browse and detail URLs, and mobile navigation closing the menu. The 390 px pages had no horizontal overflow. The automated captures show viewports, so a complete visual review on physical mobile devices and slower image networks remains outstanding.

## Milestone 2A account screens and verification

The desktop reference is `design-references/create-account-page-mobile (2).jpeg`; the mobile reference is `design-references/create-account-page-mobile (1).jpeg`. The centered account panel, buyer/vendor selection, Google action and compact form follow those references. Differences are the shared public header required for this milestone, the added username field, and simplified icons. No Base44 sign-in or dashboard screenshots were supplied; compare those screens once available. Buyer and Vendor dashboards are deliberately minimal.

Chrome checked Create Account and Sign In at desktop width (1794 px) and 390 px; both have the shared navigation. At 390 px each menu opened, closed and followed Browse Offers, closing after navigation, without horizontal overflow. In an isolated SQLite-backed browser, manual registration for each role led to its dashboard; password sign-in led home. Dashboard → Home → Dashboard worked for both roles on mobile and desktop. New Google registration follows the dashboard destination and returning Google sign-in follows the homepage destination in simulated callback tests; real Google consent and layout on physical devices still require manual verification after credentials are configured.