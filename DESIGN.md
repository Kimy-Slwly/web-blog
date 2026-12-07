# DESIGN.md — Explore More UI/UX Specification

## 1. Visual Direction & Reference Synthesis

Blend the strongest layout patterns from three travel blog archetypes into one cohesive editorial identity:

* **Hero & Grid Rhythm (inspired by *The World Travel Guy*):** Full-width atmospheric hero banner with a dark gradient scrim, bold display tagline (`"Explore. Taste. Discover Malaysia."`), clear primary CTA, and airy 3-column destination cards.
* **Local Malaysian Content Taxonomy (inspired by *MyTravellicious*):** Prominent Malaysian state badges (Johor, Melaka, Penang, Selangor, Perak, Sabah, Sarawak), food-hunting/travelogue category pills, and an embedded homepage travel vlog section.
* **Structured Trip Planning (inspired by *Charlotte Plans a Trip*):** Clean top navigation (`Home`, `Explore`, `Categories`, `Trip Planner`, `About`, `Contact`) and a scannable **"Trip Facts" summary card** at the top of every article (`State`, `Estimated Budget (RM)`, `Duration`, `Category`, `Avg Rating`).

## 2. Color System (High Contrast / WCAG AA+)

Define all colors as CSS custom properties in `:root` inside `assets/css/style.css`:

* `--color-primary`: `#0F4C5C` (Deep Tropical Teal — navbar accents, primary headings, footer)
* `--color-primary-dark`: `#0A3642` (Hover states)
* `--color-accent`: `#D95D14` (Warm Sunset Terracotta — primary CTAs, badges, active highlights; white text contrast > 4.5:1)
* `--color-accent-hover`: `#B84B0B`
* `--color-bg`: `#F8FAFC` (Clean off-white page canvas)
* `--color-surface`: `#FFFFFF` (Cards, modals, forms)
* `--color-surface-warm`: `#FDF7F2` (Trip Facts box & featured callouts)
* `--color-text`: `#0F172A` (High-contrast slate-black body text)
* `--color-text-muted`: `#475569` (Metadata, captions — maintains > 4.5:1 contrast on white)
* `--color-border`: `#E2E8F0`
* `--color-success`: `#15803D`
* `--color-error`: `#B91C1C`

## 3. Typography & Readability

* **Display / Headings:** `'Plus Jakarta Sans', sans-serif` (weights `600`, `700`, `800`; clean modern sans-serif for Hero title, section headings, card titles, and article headlines without ornate ampersands; loaded via Google Fonts).
* **UI & Body:** `'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif`
* **Scale & Legibility:**
  * Base body text: `16px` (`17px` inside article prose), `line-height: 1.7`
  * Article prose container max-width: `72ch` for comfortable reading
  * Minimum tap target size for buttons/links on mobile: `44px` height

## 4. Key Page Components

1. **Sticky Navbar (`includes/header.php`):**
   * Left: Brand logo (`Explore More` with compass SVG icon).
   * Center: `Home`, `Explore`, `Categories`, `About`, `Contact`.
   * Right: Logged-out (`Login`, `Join Free` CTA) / Logged-in (`Trip Planner`, `Write Post`, `Admin` if admin, `Logout`).
   * Mobile (`< 768px`): Accessible hamburger button (`aria-expanded`, `aria-controls`) toggling a clean slide-down menu.
2. **Homepage Hero & Vlog Section (`index.php`):**
   * Full-bleed hero (`min-height: 70vh`) with quick search input + "Start Exploring" button.
   * 3-column **Featured Stories** grid + horizontal **Browse by State** pill bar.
   * Dedicated **Watch Our Journey** section housing a responsive `<video controls muted poster="...">` travel highlight clip.
3. **Post Card Component (reused on `index.php`, `explore.php`, `author.php`):**
   * Fixed `16:10` aspect ratio image (`object-fit: cover`, smooth `scale(1.04)` hover transition).
   * Floating category pill (top-left) + RM budget badge (top-right).
   * Card body: State tag + star rating, bold 2-line clamped title, short excerpt, author + date footer.
4. **Trip Facts Box & Audio Player (`post.php`):**
   * Rendered immediately below the article cover photo using `--color-surface-warm` and a subtle left accent border.
   * Displays 4 icon-labeled facts: **Location/State**, **Est. Budget (RM)**, **Duration**, and **Rating**, alongside a **"Save to Trip Plan"** toggle button.
   * Includes a styled HTML5 `<audio controls>` travel audio summary player on featured posts.
5. **Forms & Dashboards (`dashboard.php`, `saved-trips.php`, `admin.php`):**
   * Clean single-column or 2-column form cards with visible labels, inline client-side error hints, and clear flash feedback banners (success/error).
   * Admin analytics displayed as 4 KPI summary cards above responsive horizontally-scrollable tables (`overflow-x: auto`).

## 5. Multimedia, Accessibility & Animations

* **Images:** At least 8–10 relevant Malaysian destination/food images with descriptive `alt` attributes and `loading="lazy"`. Include a clean local fallback if an image fails to load.
* **Accessibility:** Semantic landmarks (`<header>`, `<nav>`, `<main>`, `<article>`, `<footer>`), visible `:focus-visible` outlines on interactive controls, single `<h1>` per page, proper `<label for="...">` bindings.
* **Animations:** Subtle CSS transitions (`200ms–300ms ease`) for card elevation, button hovers, and `IntersectionObserver` fade-up reveals on scroll. Respect `@media (prefers-reduced-motion: reduce)`.

## 6. Responsive Breakpoints

* **Desktop (`>= 1024px`):** 3-column post grids, full horizontal navbar, 2-column article + sidebar or wide centered layout, 4-column KPI cards.
* **Tablet (`768px – 1023px`):** 2-column post grids, wrapped filter bar, 2-column KPI cards.
* **Mobile (`< 768px`):** 1-column stacked grids, collapsible hamburger menu, stacked filter inputs, horizontally scrollable admin tables, zero horizontal page overflow.