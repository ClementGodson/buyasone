# Design reference and page inventory

Reference: the supplied desktop and mobile screenshots in `design-references/` and the verified homepage description for https://buyasone.base44.app/. The homepage has been reviewed against the desktop reference; other screens require a walkthrough or demo access.

| Page or flow | Review status | Implementation |
| --- | --- | --- |
| Homepage | Reviewed (desktop and mobile screenshots) | Milestone 1A |
| Browse Offers | Reviewed (desktop and mobile screenshots) | `/offers` |
| Offer details | Reviewed (desktop and mobile screenshots) | `/offers/{slug}` |
| Sign in | Base44 reference pending | `/login` |
| Registration | Reviewed against supplied desktop and mobile images | `/register` |
| Vendor onboarding | Pending review | Not implemented |
| Signed-in buyer and vendor dashboards | Reviewed against supplied desktop and mobile references | `/buyer/dashboard`, `/vendor/dashboard` |
| Administrative screens | Pending review | Not implemented |
| Company, contact, careers and social destinations | Pending review | Not implemented |

The public layout uses a white header, orange-to-amber hero, offer grids, three-step explanation, closing gradient call to action and footer. Offer cards use published database offers with naira prices; optional demo offers use remote sample photos. The prototype statistics are omitted. Sign-in and registration are available; vendor onboarding remains a dashboard shell. Homepage actions lead to existing sections instead. The mobile layout stacks sections, uses two card columns and a collapsible menu.

Internal links to existing pages in shared components retain normal `href` values and use Livewire 4 `wire:navigate`; same-page section links, external links and downloads use normal browser navigation. The mobile menu closes on link selection and on `livewire:navigating`. Active page navigation must follow the current route as more pages are added. For Milestone 1A, check the homepage and its section links. Once Browse Offers and offer details exist, verify Home → Browse Offers → Offer Details, Back and Forward, direct URL entry, active states and mobile menu behavior. Record new routes, forms, responsive layouts, loading, validation, error states and role permissions during future reviews.

The desktop reference uses product photography and actions for screens not yet implemented; sample photos, section-link actions and the missing statistics strip are deliberate differences. The mobile reference also includes links to unfinished screens and a statistics strip; these remain omitted. The local hero uses section actions and sample imagery, and its two-column cards show full offer names rather than truncating them.


## Milestone 1A verification

On 2026-12-03, Chrome was checked at a 390 x 844 CSS-pixel viewport against the supplied closed and open mobile menu screenshots. The header, stacked hero actions and two-column offer grid were compared; the local hero and menu contain only available section links. The menu opened and closed, and selecting How it Works closed it and positioned that section 24 px from the viewport top. Document width and scroll width were both 390 px. A fresh 1853 x 1200 desktop viewport capture after the content-width adjustment was compared with the desktop reference. Captures are local, ignored artifacts under storage/app.

Manual follow-up: review the complete page on a physical mobile device and assess remote image availability; the browser captures cover viewports rather than a complete full-page visual comparison. Once offer pages exist, perform the navigation history and direct-entry checks described above.


## Milestone 1B

Routes: / is Home, /offers is Browse Offers, and /offers/{slug} is an offer detail; unknown slugs return 404. Home, browse and detail now use the same published database offers; sample data is opt-in through the local demo seeder. Browse supports a search, category chips and price sorting, including an empty result state. The progress bar counts funded units toward the quantity target; funding is not implemented and progress is zero. No purchase or settlement functionality is implemented.

Desktop and 390 px mobile viewport captures were compared with the supplied browse and detail screenshots. The layout retains the reference's offer grid and two-column or stacked detail arrangement. Intentional differences include naira prices, local sample products and images, an explicit sort control and search button, wrapping category chips on mobile, full product names, and sample funded-unit progress rather than the prototype's joined-buyer count. Start and Join actions are omitted until group buying exists. Remote sample images did not load in some desktop captures, although they loaded in mobile captures; confirm availability in a normal browser and replace them with suitable local assets later.

Chrome verified Home → Browse → Details without a full document reload, Back and Forward, direct browse and detail URLs, and mobile navigation closing the menu. The 390 px pages had no horizontal overflow. The automated captures show viewports, so a complete visual review on physical mobile devices and slower image networks remains outstanding.

## Milestone 2A account screens and verification

The desktop reference is `design-references/create-account-page-mobile (2).jpeg`; the mobile reference is `design-references/create-account-page-mobile (1).jpeg`. The centered account panel, buyer/vendor selection, Google action and compact form follow those references. Differences are the shared public header required for this milestone, the added username field, and simplified icons. No Base44 sign-in or dashboard screenshots were supplied; compare those screens once available. Buyer and Vendor dashboards are deliberately minimal.

Chrome checked Create Account and Sign In at desktop width (1794 px) and 390 px; both have the shared navigation. At 390 px each menu opened, closed and followed Browse Offers, closing after navigation, without horizontal overflow. In an isolated SQLite-backed browser, manual registration for each role led to its dashboard; password sign-in led home. Dashboard → Home → Dashboard worked for both roles on mobile and desktop. New Google registration follows the dashboard destination and returning Google sign-in follows the homepage destination in simulated callback tests; real Google consent and layout on physical devices still require manual verification after credentials are configured.
## Milestone 2B dashboard layouts and route inventory

The supplied `buyasone_buyers_dashboard_*` and `buyasone_vendors_*` screenshots cover the buyer overview, group buys, vendor overview, listings, clients and mobile drawers. Some filenames contain spelling mistakes. The two existing routes are `/buyer/dashboard` and `/vendor/dashboard`; they remain behind authentication and role checks. Overview, My Group Buys, My Listings and Clients are client-side sections on their respective dashboard, not separate routes. Home, Browse Offers and Logout use existing working endpoints. Registration still redirects to the role dashboard; returning sign-in redirects to Home, whose Dashboard link returns to the saved role.

The shared dark sidebar, top bar, summary cards and mobile drawer follow the references. The reference transactions, counts and currency figures are intentionally replaced with unavailable or future-feature messages: there is no account activity data yet. Publishing, collection-code verification, campaigns, orders and payouts are not implemented. Use the dashboard menus to inspect the empty sections. The dashboard uses simplified vector icons, and mobile shows a collapsible drawer with an overlay. Screenshots are locally supplied reference files.

On 2026-12-14, isolated browser accounts were checked at 1794 px and 390 px. For both roles Dashboard → Home → Dashboard passed at each width; the mobile drawer opened and closed after selecting a section, and document width matched the viewport. Feature tests verified guest and cross-role denial. The supplied captures were compared to desktop and mobile viewports; a vendor overview desktop reference was not supplied, so its layout follows the vendor desktop shell and mobile overview. A physical-device review remains outstanding.

The user reports Google sign-in working locally. The role and whether the real test was first-time registration or returning sign-in were not specified; real provider checks for each buyer/vendor registration and returning-sign-in path remain outstanding. Automated callback tests cover both roles. Password recovery and email verification are not implemented and remain required before production.
## Milestone 3A vendor offers and campaign routes

The supplied vendor listing desktop/mobile screenshots and Add New Listing desktop/mobile screenshots were reviewed. `/vendor/offers` lists the signed-in vendor's own listings; `/vendor/offers/create` creates a draft; `/vendor/offers/{slug}` previews it and publishes it; `/vendor/offers/{slug}/edit` edits drafts. Public routes remain `/`, `/offers`, `/offers/{slug}` and `/offers/{slug}/image`. Only published offers appear publicly; draft details and private images are restricted to the owner. Unknown public offers return 404. Published offers remain visible as Closed after their closing date; no published fields can be edited. One offer is one campaign, and funded units remain zero until funding exists.

The shared vendor dashboard navigation, colours, typography and cards carry through. The screenshot's modal becomes a dedicated page in the dashboard shell, with a stacked mobile form. The form uses an uploaded image, group price in naira, target and Lagos closing time; prototype listing types, retail prices, stock, trending toggles and sample activity are omitted. Preview and edit views without supplied references follow the existing dashboard styles. Published listings cannot be edited. The later unpublish follow-up adds an owner-confirmed action; republishing remains unavailable. Checkout, campaign joining, escrow and payouts are not available.

On 2026-12-16 a headless Chrome run against an isolated local MySQL database created and previewed a draft, published it and found it on Browse Offers. At 1440 px the form and preview were captured; at 390 px the listing and form were captured and compared with the supplied references. Both mobile screens had a 390 px document width with no horizontal overflow; the dashboard drawer opened and closed on navigation. Automated feature tests also cover editing, invalid input, draft/image privacy, cross-vendor and cross-role denial, and expiration. Captures are ignored local artifacts in `storage/app`; the isolated verification database is `buyasone_verify_3a_20261216`. A complete physical-device review, mobile preview/edit interaction, and comparison of the full scrollable form remain manual follow-ups. The reference offers a compact modal and fields beyond this milestone, so the dedicated page is deliberately taller.

Password recovery and email verification remain unimplemented and are required before production. Real Google checks for each role and registration/returning path remain outstanding as described in Milestone 2B.
## Vendor unpublish follow-up

An owner can confirm Unpublish on the vendor offer preview. The listing remains in My Listings as Unpublished, retains its published and unpublished times, and its terms stay locked. Public listing, detail and image access ends; the owner keeps preview and image access. The confirmation uses the existing dashboard styling. Republishing is not implemented. Payment-related blocking is a future checkout acceptance criterion, not an active guard.

The listing form now uses a prominent Upload Image control with a selected filename and field-level errors. The vendor dashboard shows the saved display name or a neutral greeting for generated Google names; /profile lets signed-in users update the display name.

On 2026-12-17, Chrome verified the orange image control at 1440 px and 390 px. Mouse, keyboard Space, and mobile touch opened the picker; selecting an image showed its filename and Change Image, and test drafts saved and displayed the image at both widths. The 390 px page had no horizontal overflow. Profile and Google callback behavior were verified by feature tests; real Google consent for these changes remains a manual check.


On 2026-12-17, Home and Browse cards were checked in Chrome at 1440 px and 390 px using the supplied wig image and portrait and landscape uploads in the isolated verification database. All images loaded at their original proportions inside equal 4:3 areas with a neutral background. Vendor Overview now shows the signed-in vendor's count across drafts, published, closed and unpublished listings.


Public Home and Browse offer cards use square image frames with a neutral background and contain the complete image. Offer details also contain the complete image in a square frame.

Chrome verification on 2026-12-17 used the supplied wig and portrait and landscape uploads on Home and Browse at 1440 px and 390 px. Their frames measured 325 x 325 px and 167 x 167 px respectively and used contain; a portrait offer detail also used contain. Cards aligned in the captured viewports.

## Milestone 3B buyer requests

Open offer details link to the quantity form and review screen; buyer dashboard My Group Buys lists only the signed-in buyer's unpaid requests, including closed or unpublished offers. The new screens follow the existing public form and dashboard card styles; no specific reference was supplied. Joining does not reserve stock, fund a campaign or initiate payment. A buyer can have one request per offer; resubmitting retains the original request.

On 2026-12-18, the buyer review and saved request were verified in Chrome using an isolated MySQL database at 1440 px and 390 px; neither viewport had horizontal overflow. The stored quantity was 3, unit price 123456 kobo and total 370368 kobo. Physical-device review remains outstanding.


On 2026-12-18, Home and Browse cards with and without an original price were checked in Chrome at 1440 px and 390 px using isolated MySQL offers. The square cards show the calculated orange discount, Lagos expiry, target and progress without horizontal overflow. Automated component tests cover 32 of 50 and 65 of 50 synthetic funded units; the latter caps the bar at 100 percent. The application has no confirmed-payment or inventory data yet, so paid progress and sold-out status require the checkout milestone and a real-data visual review.

## Milestone 4A round and simulation screens

Public cards and offer details show the current round's funded count, deadline and Sold Out or Temporarily reserved state. The join form shows units available after active reservations. Vendor listing pages use one round quantity and present manual or one-time automatic reopening. My Group Buys identifies requests and orders by round and includes image fallback; vendor profile settings control the accessible Call and WhatsApp actions. Simulation forms and controls are available only in the local/testing environment. No dedicated Base44 references were supplied for these new states, so they reuse the existing BuyAsOne layouts.

On 2026-12-22 Chrome automation could not initialize: the Windows helper exited with `helper_unknown_error: setup refresh had errors`. Desktop and 390 px visual and interaction checks remain manual for Home/Browse progress, Offer Details and contact icons, quantity/review, simulated checkout/order, buyer My Group Buys image fallback, vendor listing and reopening forms, and the vendor profile contact settings. Physical-device checks also remain outstanding.

## Listing buyer enquiries follow-up

Add and Edit Listing share a Buyer enquiries fieldset with independent Call and WhatsApp controls. The settings apply across the vendor account; the Profile link is where the international phone number is configured. Public offer icons require both opt-in and a valid number. The controls reuse the existing dashboard form styles.

The buyer Join route remains buyer-only: a signed-in vendor receives 403. The separate-account vendor-to-buyer flow and the contact preferences are covered by feature tests. Desktop and 390 px browser checks of both listing forms, the Profile link, public contact icons and buyer join/checkout remain manual because Windows browser automation failed to start in this session.
