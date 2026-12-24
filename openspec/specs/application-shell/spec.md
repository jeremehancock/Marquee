# Application Shell Specification

## Purpose

The foundation every other capability sits on: a single HTTP entry point, typed
configuration read once from the environment, centralized error handling and
logging, a health endpoint for container orchestration, and server-rendered
pages built on a shared layout.

This capability owns *how the application runs*, not what it does. Anything
about posters, Plex, or the gallery belongs elsewhere.

## Requirements

### Requirement: HTTP application bootstrap
The system SHALL serve all HTTP traffic through a single public front
controller that builds a dependency-injection container, registers middleware,
and dispatches to route handlers.

#### Scenario: Front controller handles a known route
- **WHEN** a request arrives for a registered route
- **THEN** the front controller dispatches it to the matching handler and
  returns the handler's response

#### Scenario: Unknown route returns 404
- **WHEN** a request arrives for a path with no registered route
- **THEN** the system responds with HTTP 404 and a rendered not-found page

### Requirement: Typed configuration from environment
The system SHALL resolve all configuration exactly once at bootstrap into
immutable, typed configuration objects, applying documented defaults when a
value is absent.

Where each setting comes from is defined by `settings`. The directories that
locate the settings store itself, the error-display switch, and the Plex server
address are read from the environment; every other setting is resolved from the
settings store, which the environment seeds once. This requirement governs the
bootstrap contract — read once, immutable, typed, defaulted — not the source.

Every setting SHALL have a default that the system applies when the value is
absent or empty, and each of those defaults SHALL be asserted by a test. A
default is a promise about where a self-hosted install keeps its data; one that
nothing asserts can be moved by a refactor with no test failing and no user
warned. This holds for every setting the configuration reads, not only the ones
documented for users — an undocumented setting is still a location something
depends on.

Settings that name a filesystem directory SHALL default to a path on the
persistent `/config` volume, and SHALL have any trailing separator removed before
the value is exposed. Paths are composed by appending, so an untrimmed trailing
slash produces a doubled separator in every path built from it. Trimming SHALL
apply uniformly to every directory setting, so that none of them behaves
differently from its siblings.

The Plex authentication token SHALL come from the persisted connection store
written by signing in to Plex, and SHALL NOT be read from the environment, nor
from the settings store. A `PLEX_TOKEN` variable, if present, SHALL NOT be used
to authenticate to Plex — the system MAY read it only to tell the user it is no
longer used. Resolution SHALL still happen once at bootstrap into the same
immutable configuration object.

The Plex server address SHALL be resolved from `PLEX_SERVER_URL` in the
environment at every bootstrap, and SHALL NOT be read from the settings store.
Signing in supplies a credential, never an address, and the two SHALL remain
separately sourced: a credential is obtained by an authorization the user
performs, while an address is configuration that requires access to the host.

An address that cannot be parsed SHALL be exposed as no address at all, so that
"configured" at bootstrap and "usable" at request time cannot disagree.

#### Scenario: Default applied for missing variable
- **WHEN** an optional setting such as the site title is not set in the store or
  the environment
- **THEN** the corresponding configuration value uses its documented default
  ("Marquee")

#### Scenario: Directory settings default onto the persistent volume
- **WHEN** none of the directory variables is set
- **THEN** the poster directory, the data directory, and the session directory
  each resolve to their named default beneath `/config`

#### Scenario: A trailing separator is trimmed from a directory setting
- **WHEN** any directory variable is set to a path ending in `/`
- **THEN** the configuration exposes the path without the trailing separator
- **AND** the behaviour is the same for every directory setting

#### Scenario: Boolean and integer coercion
- **WHEN** a value expected to be boolean is set to `"1"`, `"true"`, `"yes"`,
  or `"on"` in any casing
- **THEN** the configuration exposes it as boolean `true`
- **WHEN** it is set to any other non-empty value
- **THEN** the configuration exposes it as boolean `false`
- **WHEN** a value expected to be an integer is set to a numeric string
- **THEN** the configuration exposes it as an integer

#### Scenario: Stored token is the credential
- **WHEN** a token has been stored by signing in to Plex
- **THEN** Plex requests are made with the stored token

#### Scenario: An environment token is not a credential
- **WHEN** `PLEX_TOKEN` is set in the environment and no token has been stored
- **THEN** the system treats Plex as not connected
- **AND** no Plex request is made with the value of `PLEX_TOKEN`

#### Scenario: No token at all
- **WHEN** no token has been stored
- **THEN** the system reports Plex as not connected

#### Scenario: The server address comes from the environment
- **WHEN** `PLEX_SERVER_URL` is set in the environment
- **THEN** Plex requests are made against that address
- **AND** no attempt is made to resolve the address from the settings store

#### Scenario: An unusable server address is treated as absent
- **WHEN** `PLEX_SERVER_URL` is set to a value that cannot be parsed as a URL
- **THEN** the configuration exposes no server address
- **AND** the system reports Plex as not configured rather than raising an error

#### Scenario: Configuration is resolved once per request
- **WHEN** a request is served
- **THEN** the settings store is read during bootstrap
- **AND** no later code path reads it again to answer that request

### Requirement: Health endpoint
The system SHALL expose an unauthenticated `GET /health` endpoint that reports
service readiness for container healthchecks.

#### Scenario: Health check without authentication
- **WHEN** an unauthenticated client requests `GET /health`
- **THEN** the system responds with HTTP 200 and a JSON body indicating status
  "ok" without requiring a session

### Requirement: Centralized error handling and logging
The system SHALL catch unhandled errors, render a safe error response, and log
diagnostic detail to a file under the data directory without exposing stack
traces to the client.

#### Scenario: Unhandled error is logged and hidden
- **WHEN** a request handler throws an uncaught exception
- **THEN** the system responds with a generic HTTP 500 error page
- **AND** the exception detail is written to the application log
- **AND** no stack trace is included in the HTTP response

#### Scenario: JSON error for API clients
- **WHEN** a request with `Accept: application/json` triggers an error
- **THEN** the system responds with a JSON error object and an appropriate
  HTTP status code

### Requirement: Server-rendered pages with shared layout
The system SHALL render HTML pages with a templating engine using a shared base
layout, exposing both the configured site title and the fixed product name to
every page. The configured site title SHALL identify the site; the product name
SHALL identify the software. Wherever the layout presents the product name as
footer chrome — the page footer and the navigation drawer's footer — that name
SHALL link to the project website.

#### Scenario: Pages extend the base layout
- **WHEN** any HTML page is rendered
- **THEN** it extends the shared base layout and displays the configured
  `SITE_TITLE` as the brand in the page header

#### Scenario: Footer names the product
- **WHEN** any HTML page is rendered
- **THEN** its footer displays the product name and the current version,
  regardless of how `SITE_TITLE` is configured

#### Scenario: Page footer links to the project website
- **WHEN** a user activates the product name in the page footer
- **THEN** the project website at `https://getmarquee.now` opens in a new
  browsing context
- **AND** the version text and any update note continue to be displayed
  alongside it

#### Scenario: Drawer footer links to the project website
- **WHEN** a user activates the product name in the navigation drawer's footer
- **THEN** the project website at `https://getmarquee.now` opens in a new
  browsing context, leaving the drawer's page in place
- **AND** the version text and any update note continue to be displayed
  alongside it

#### Scenario: Product name is not configurable
- **WHEN** the application reads its configuration from the environment
- **THEN** the product name is a fixed value that no environment variable can
  override
- **AND** `SITE_TITLE` defaults to that same product name, so an install that
  does not set it presents the product name throughout

### Requirement: Consistent custom tooltips
Tooltips across the application SHALL be rendered by a single themed custom
tooltip component rather than the browser's native `title=` tooltip, so hint text
matches the app's look and can display content the native tooltip cannot present
well (such as a poster's full title). Any element that offers a tooltip SHALL
declare its text through a `data-tooltip` attribute, and the shared tooltip SHALL
appear on pointer hover and on keyboard focus for focusable targets, including
targets added to the page after load (e.g. via AJAX or client-side rendering).
Removing a native `title` from an icon-only control SHALL NOT remove that
control's accessible name — the name SHALL be preserved by an `aria-label`.

Tooltips are a pointer-device affordance. The shared tooltip SHALL be shown only
on a device whose primary input can hover with a fine pointer (a mouse or
trackpad). On a touch device no tooltip SHALL be shown by any trigger — pointer
events, the focus a tap places on a control, or programmatic display — so a tap
never leaves a hover hint stranded over the interface. The device capability
SHALL be evaluated at the moment a tooltip would be shown rather than only once
at page load, so a device whose input situation changes (a touchscreen laptop, or
a tablet that gains or loses a mouse) is judged by its current capability; a
tooltip already on screen SHALL be dismissed if the device stops qualifying.

A tooltip whose only purpose is to reveal text the host element has visually
truncated SHALL be shown only while that host is actually truncated. Such a host
SHALL declare that its tooltip is conditional, and the system SHALL determine
truncation from the element's rendered size at the moment a tooltip would be
shown — not once at page load — so a host that changes width (a window resize, a
different breakpoint, a late-loading font) is judged by its current state. A host
whose text fits SHALL show no tooltip. Hosts that carry a genuine hint rather
than a repetition of their own visible text SHALL be unaffected and SHALL always
show their tooltip.

Suppressing tooltips SHALL NOT remove any information a touch user needs: every
tooltip host SHALL remain usable and SHALL retain its accessible name, which
assistive technology exposes on every device regardless of tooltip suppression.

A non-interactive element that carries a tooltip (such as a poster caption) SHALL
present a cursor that signals a tooltip — a `help` cursor — rather than the
text/I-beam cursor used for editable text, so hovering it reads as "more
information is available" rather than "edit this." That cursor SHALL follow the
same condition as the tooltip itself: a host whose tooltip is suppressed because
its text is not truncated SHALL NOT present the `help` cursor, so the cursor
never promises a tooltip that will not appear. Interactive tooltip hosts (links
and buttons) SHALL keep their normal pointer affordance.

Tooltip text SHALL be phrased for the pointer users who are the only audience
that can see it, and SHALL NOT instruct the reader to tap.

#### Scenario: Custom tooltip replaces the native tooltip
- **WHEN** a user on a hover-capable pointer device hovers an element that offers
  a tooltip
- **THEN** the themed custom tooltip is shown and no separate native browser
  tooltip appears

#### Scenario: Tooltip works on keyboard focus
- **WHEN** a user on a hover-capable pointer device moves keyboard focus to a
  focusable element that offers a tooltip
- **THEN** the custom tooltip is shown for that element

#### Scenario: Tooltip works on dynamically added content
- **WHEN** an element with a tooltip is added to the page after initial load
  (such as paginated results or client-rendered previews)
- **THEN** hovering it on a hover-capable pointer device shows the custom tooltip
  just as for elements present at load

#### Scenario: Icon-only control keeps its accessible name
- **WHEN** an icon-only control that previously relied on a native `title` is
  converted to the custom tooltip
- **THEN** the control still exposes an accessible name to assistive technology

#### Scenario: Truncated text shows its tooltip
- **WHEN** a user on a hover-capable pointer device hovers a host whose tooltip
  is conditional on truncation and whose text is too long to fit, so it is shown
  with an ellipsis
- **THEN** the custom tooltip is shown with the full text

#### Scenario: Text that fits shows no tooltip
- **WHEN** a user on a hover-capable pointer device hovers a host whose tooltip
  is conditional on truncation and whose text fits entirely within it
- **THEN** no tooltip is shown, because the tooltip would only repeat text that
  is already fully visible

#### Scenario: Truncation is re-evaluated, not cached
- **WHEN** a host that fits at one window size is narrowed until its text
  truncates (or a truncated host is widened until its text fits)
- **THEN** the next hover is judged by the host's current rendered size, showing
  the tooltip only if the text is truncated at that moment

#### Scenario: Hint tooltips are not conditional
- **WHEN** a user hovers a tooltip host whose text is a hint rather than a
  repetition of the host's own visible text (such as a pagination step or the
  Sort trigger)
- **THEN** the tooltip is shown regardless of any truncation

#### Scenario: Non-interactive tooltip host signals a tooltip
- **WHEN** a user hovers a non-interactive element that carries a tooltip (such
  as a truncated poster caption)
- **THEN** the cursor indicates a tooltip (a `help` cursor) rather than the
  text/I-beam cursor

#### Scenario: Host with no tooltip to show signals nothing
- **WHEN** a user hovers a non-interactive host whose conditional tooltip is
  suppressed because its text is not truncated
- **THEN** the cursor does not indicate a tooltip

#### Scenario: Touch device never shows a tooltip
- **WHEN** a user on a touch-only device touches, long-presses, or scrolls over
  an element that offers a tooltip
- **THEN** no tooltip is shown

#### Scenario: Tapping a control that offers a tooltip
- **WHEN** a user on a touch-only device taps a focusable control that offers a
  tooltip (such as the Sort trigger) and the tap moves focus to that control
- **THEN** no tooltip is shown, and the control performs its normal action

#### Scenario: Device capability is re-evaluated, not cached
- **WHEN** the device's pointer capability changes after page load
- **THEN** the next tooltip trigger is judged by the current capability, and a
  tooltip that is on screen when the device stops qualifying is dismissed

#### Scenario: Tooltip text addresses a pointer user
- **WHEN** a tooltip presents an instruction for interacting with its host
- **THEN** the wording refers to clicking rather than tapping

### Requirement: App-style tray dismissal
Every bottom-sheet tray in the application (the app-wide actions menu, and the
poster-library poster/sort/import trays) SHALL present a centered grab handle at
its top instead of a close (×) button, and SHALL be dismissible by dragging the
tray downward past a threshold as well as by tapping the backdrop and pressing
Escape, so the trays behave like native app sheets.

#### Scenario: Tray shows a grab handle, not a close button
- **WHEN** any tray is open
- **THEN** it shows a centered grab handle at the top and no × close control

#### Scenario: Swipe down dismisses a tray
- **WHEN** the user drags an open tray downward past the dismissal threshold from
  its handle or heading
- **THEN** the tray closes

#### Scenario: Backdrop and Escape still dismiss a tray
- **WHEN** the user taps outside an open tray or presses Escape
- **THEN** the tray closes

### Requirement: Persisted state is recreatable
Everything Marquee persists SHALL be recreatable from Plex: the poster files
under the posters directory and the SQLite database under the data directory
together form a cache of Plex's artwork and of the mapping back to the Plex items
it came from. Removing either SHALL return Marquee to its first-run state rather
than a broken one — the system SHALL recreate the database schema and any missing
directory on demand, without manual repair and without a reinstall.

The one thing this invariant does not preserve is artwork that never left
Marquee. A poster the user applied to an item was uploaded to Plex and locked
there, so a later import brings it back; a poster only ever stored locally has no
upstream copy and is gone. That boundary is what makes a hand-run reset safe to
document, so the system MUST NOT begin persisting state that only exists locally
and cannot be rebuilt from Plex, except where an exception below applies.

Connection credentials are the first exception, and they do not weaken the
invariant. A token obtained by signing in cannot be rebuilt from Plex, because
it is what reaches Plex in the first place. Losing it SHALL return the user to
the sign-in prompt — which is first-run state, not a broken one — and the system
SHALL keep it outside the SQLite database so that deleting the database remains
a safe reset that costs only the cache.

Scheduling state is the second, and it is admitted under a stated bound rather
than by precedent. Which scheduled run last completed cannot be rebuilt from
Plex, so the system MAY persist it **only** because losing it costs at most one
redundant run of work that is idempotent — an import that finds nothing changed
in Plex downloads nothing. State that fails that bound SHALL NOT be added under
this exception, and the bound SHALL be restated wherever it is relied on rather
than assumed to generalise.

Losing this state SHALL therefore behave like first-run state: the next
scheduled run treats its slot as unrun and performs one import. It SHALL NOT
raise an error, and SHALL NOT leave scheduling disabled. Deleting the database
remains a safe reset, now costing the cache and one import rather than the cache
alone.

The titles hidden from the Poster Wall are the third. Which titles a user chose to
hide cannot be rebuilt from Plex, so the system SHALL keep them outside the
database, as it does the credentials. Losing them SHALL return the wall to its
first-run state, in which nothing is hidden, and SHALL cost no poster, setting or
connection.

#### Scenario: Database removed
- **WHEN** the SQLite database file is deleted while the container is stopped and
  Marquee is started again
- **THEN** the system recreates the schema on first use and serves pages normally
- **AND** a subsequent import rebuilds the Plex item mappings from scratch

#### Scenario: Posters directory removed
- **WHEN** the posters directory or one of its category directories is missing
- **THEN** the gallery reports that category as empty rather than failing
- **AND** the next import recreates the directory and stores posters into it

#### Scenario: Reset returns art that Plex holds
- **WHEN** a user removes both the posters directory and the database, restarts,
  and runs an import
- **THEN** every poster the user had previously sent to Plex is imported back,
  because Plex holds and locks that artwork

#### Scenario: Deleting the database keeps the connection
- **WHEN** the SQLite database is deleted and Marquee is restarted
- **THEN** a previously stored Plex token still authenticates requests, because
  it is not held in the database

#### Scenario: Losing the stored credential returns to first-run
- **WHEN** the stored Plex token is removed
- **THEN** the system presents the sign-in prompt rather than an error state

#### Scenario: Deleting the database costs one scheduled run
- **WHEN** the SQLite database is deleted and a scheduled run is next due
- **THEN** that run performs one import rather than reporting an error
- **AND** scheduling continues normally afterwards

#### Scenario: Deleting the database keeps hidden titles
- **WHEN** the SQLite database is deleted, Marquee is restarted, and an import is
  run
- **THEN** titles hidden from the Poster Wall are still hidden

#### Scenario: Losing the hidden titles shows everything
- **WHEN** the record of hidden titles is removed
- **THEN** every movie and TV show can appear on the wall, and no error is shown

### Requirement: Page header aligns with the content column on desktop
On a pointer/desktop-width screen the shared layout's page header SHALL place its
brand and its navigation at the same left and right edges as the page content
below them, so the header reads as part of the same column rather than as chrome
pinned to the viewport. The header itself SHALL continue to span the full
viewport width, and SHALL be presented as page-coloured chrome separated from the
content by a single rule along its bottom edge — matching the presentation of the
project's landing page — rather than as a raised or bordered panel. Where the
viewport is narrower than the content column's maximum width, the header's
contents SHALL fall back to the same edge spacing the content column uses at that
width. On a narrow screen the header SHALL be unchanged: a full-width bar flush
with the top and side edges of the viewport, keeping its existing surface,
bottom border, and spacing.

#### Scenario: Header contents align with the content column on a wide screen
- **WHEN** a page that extends the shared layout is viewed on a screen wider
  than the content column's maximum width
- **THEN** the brand starts at the same horizontal position as the content below
  it, and the navigation ends at that content's right edge

#### Scenario: Header reads as page-coloured chrome on a wide screen
- **WHEN** a page that extends the shared layout is viewed on a pointer/desktop
  screen
- **THEN** the header spans the full viewport width, is drawn in the page
  background rather than a raised surface, and is separated from the content by
  a single rule along its bottom edge

#### Scenario: Narrow screens keep the full-width bar
- **WHEN** a page that extends the shared layout is viewed on a narrow screen
- **THEN** the header is full-width, flush to the top and side edges, drawn on
  the raised surface with a bottom border, and none of the desktop alignment or
  page-coloured treatment applies

#### Scenario: Header and content agree at intermediate widths
- **WHEN** the viewport is wider than a narrow screen but narrower than the
  content column's maximum width
- **THEN** the header's contents use the same edge spacing as the content
  column, so the two still line up

#### Scenario: Alignment does not alter the header's contents
- **WHEN** the header is rendered on any page that extends the shared layout,
  including the login page which renders no navigation
- **THEN** the brand, the desktop secondary navigation actions, the Log out
  control, the menu control, and the navigation tray are presented and behave as
  their own requirements specify, unaffected by the header's alignment or colour

### Requirement: Header brand mark matches the logo asset
The brand mark rendered inline in the page header SHALL draw the same shapes as
`public/assets/logo.svg`, the canonical source of the mark. The header markup is
a duplicate of that asset kept inline so it can be styled and animated, so any
edit to the logo SHALL be reflected in both. A user SHALL never see one mark in
the browser tab or on their home screen and a different one in the header.

#### Scenario: Header mark and logo asset draw the same shapes
- **WHEN** a page rendered from the shared layout is served
- **THEN** the inline brand SVG in the header contains every path and rect
  geometry declared by `public/assets/logo.svg`
- **AND** it declares no shape geometry that the asset does not

#### Scenario: Editing the logo asset alone is detectable
- **WHEN** `public/assets/logo.svg` is changed without the inline header copy
  being updated to match
- **THEN** the application-shell test suite fails, rather than the two marks
  silently diverging

### Requirement: Poster provider attribution

The shared layout SHALL credit the providers whose artwork reaches the user
through Marquee's poster source: TMDB, TheTVDB, fanart.tv, TVmaze and Mediux. The credit
SHALL consist of the label `Posters provided by:` followed by each provider's
logo, and each logo SHALL link to that provider's own website in a new browsing
context. The logos SHALL be served as local static assets, so the credit renders
without a request to any third party.

The credit SHALL be part of the same footer chrome that carries the product name
and version, and SHALL be reachable on every screen size: on a pointer/desktop
screen it appears in the page footer, and on a narrow screen — where the page
footer is hidden — it appears in the navigation drawer's footer. In both places
it SHALL sit above the product name and version rather than replacing them.

The provider list SHALL be defined in exactly one place, so the two footers can
never credit different sets of providers. Providers whose artwork the poster
source does not return SHALL NOT be credited.

The order the providers are credited in SHALL be the order the Find Posters tab
sections them in, and the two SHALL NOT disagree. This credit is the definition
of that order; the section order follows it.

This footer credit stands for the set of services Marquee draws on. It does not
discharge an attribution a licence attaches to an individual image — that is
carried, for the subset of candidates the poster source marks as requiring it, by
the per-candidate credit specified under `poster-sources`. Nor does it stand in for
a creator's name, which the full-screen preview shows for each candidate that has one. They coexist:
none replaces another, and crediting a service here SHALL NOT be treated as
having credited any particular poster it supplied.

Each logo link SHALL name its provider through the shared custom tooltip and
SHALL NOT carry a native `title`, so the hint the credit offers is drawn in the
application's own tooltip rather than the browser's. This is the same rule the
`Consistent custom tooltips` requirement states for the application as a whole;
it is restated here because this credit is where a native tooltip most recently
survived, and because the hosts are links whose only content is an image, where
a `title` is easy to reintroduce as if it were the accessible name. It is not:
the link's accessible name SHALL come from the logo's alternative text, so it is
exposed to assistive technology and on touch devices, where no tooltip is shown.
The tooltip SHALL name the provider it links to, and the two SHALL NOT disagree.

The hint each logo carries is a genuine hint rather than a repetition of visible
text — a logo is a mark, not a readable name — so it SHALL be shown whenever its
device qualifies, without any truncation condition.

#### Scenario: Page footer credits the providers

- **WHEN** any HTML page is rendered
- **THEN** its footer displays the label `Posters provided by:` with the TMDB,
  TheTVDB, fanart.tv, TVmaze and Mediux logos
- **AND** the product name and version continue to be displayed below them

#### Scenario: Provider logo links to the provider

- **WHEN** a user activates a provider's logo in either footer
- **THEN** that provider's own website opens in a new browsing context, leaving
  the current page in place

#### Scenario: Attribution is reachable on a phone

- **WHEN** a user on a narrow screen opens the navigation drawer
- **THEN** the drawer's footer displays the same credit line and logos, above
  its product name and version
- **AND** the page footer, which is hidden at that width, is not the only place
  the credit appears

#### Scenario: Logos are served locally

- **WHEN** a page carrying the attribution is rendered
- **THEN** each logo resolves to an asset served by Marquee itself
- **AND** no provider logo is loaded from a third-party host

#### Scenario: Uncredited providers are absent

- **WHEN** the attribution is rendered
- **THEN** it credits only providers the poster source returns artwork from
- **AND** a service the poster source returns nothing from is absent

#### Scenario: Credit order and section order agree

- **WHEN** the order the footer credits its providers in is compared with the
  order the Find Posters tab shows its sections in
- **THEN** the two are the same

#### Scenario: Hovering a logo shows the app's tooltip

- **WHEN** a user on a hover-capable pointer device hovers a provider's logo in
  either footer
- **THEN** the shared themed tooltip is shown naming that provider
- **AND** no native browser tooltip appears alongside it

#### Scenario: A logo link carries no native title

- **WHEN** the attribution is rendered
- **THEN** none of its logo links carries a `title` attribute

#### Scenario: A logo link keeps its accessible name without a title

- **WHEN** assistive technology reports a provider's logo link, on any device
- **THEN** it announces that provider's name, taken from the logo's alternative
  text rather than from a tooltip

#### Scenario: The tooltip and the accessible name agree

- **WHEN** a provider's tooltip text is compared with the name its link exposes
  to assistive technology
- **THEN** the two name the same provider

#### Scenario: Touch shows no tooltip and loses nothing

- **WHEN** a user on a touch device taps a provider's logo
- **THEN** no tooltip is shown
- **AND** the link still opens that provider's website, and its accessible name
  is unaffected

### Requirement: App-wide mobile actions menu and its destinations
The shared layout SHALL provide an app-wide **actions** menu for small screens so
that the application's secondary actions are reachable from every authenticated
page without crowding the content. The menu's entries are predominantly actions
rather than in-place navigation destinations: on a narrow screen Import from Plex,
Orphans, Settings, the Plex connection and Support Development open as trays over
the current page, Poster Wall opens in a new browsing context, and Log out is an
action. The trigger's glyph SHALL therefore signify an overflow / "more actions"
affordance rather than a hamburger, which conventionally promises an
edge-anchored navigation drawer the menu does not provide.

Settings SHALL open as a tray on a narrow screen rather than navigating to its own
page, in the same presentation Import from Plex and Orphans use — the taller tray
the application reserves for a tray that holds a whole page. A settings form is
long, so the tray SHALL scroll its own content rather than the page behind it, and
SHALL be reachable and dismissable by the same gestures as every other tray. This
reverses an earlier requirement that Settings navigate at every width on the
grounds that a form that long is worse in a bottom sheet than on a page: what makes
the tray work is the tall presentation plus the save contract below, and what made
the page wrong on a phone is that leaving the gallery to change how the gallery
behaves puts the way back in a "Back to gallery" link rather than in the swipe and
backdrop the device already offers.

Saving from the settings tray SHALL close the tray and reload the page. Settings
change what the page behind the tray is showing — the site title in the header, how
many posters a page holds, the order they are in, which libraries are visible — so a
save that left that page in place would leave it describing configuration that no
longer applies. The reload SHALL carry the same saved-settings confirmation the
settings page itself gives, so the save is acknowledged rather than merely enacted.
A submission that fails validation SHALL leave the tray open, showing the same
errors against the same fields the page would show, without reloading anything.

`/settings` SHALL remain a page in its own right. The tray is a second presentation
of that page and not a replacement for it: a pointer/desktop screen, a direct link,
and any page that cannot host the tray SHALL all continue to reach the settings
screen by navigating to it.

The connection screen SHALL open as a tray on a narrow screen on the same terms,
in the same tall presentation, reached from the connection status rather than from
a navigation entry — see "The Plex connection is shown as a status, not a
destination". It is the entry a user touches most casually, because it is a
reading rather than an errand, and it was the last one that charged a page load
for a glance.

Unlike the import tray, the connection tray SHALL be fetched on every open. What
it reports decays: the connection screen asks the Plex server for its name, and
the connection can be gone since the page behind the tray was rendered.

Disconnecting from the connection tray SHALL navigate to the connection screen
rather than resolving in place. Every other tray leaves a usable page behind it;
this action does not, because it is what the connection gate turns a user away
for. Following the form is what puts the user in front of the confirmation and
the way back in.

On a narrow screen the topbar SHALL present a single overflow menu control;
activating it SHALL open a tray listing the secondary links (Poster Wall, Import
from Plex, Orphans, Settings, Support Development, and Log out). The control's accessible
name and the tray's heading SHALL both name these as actions, so what the glyph
signifies is also what the menu calls itself. The tray SHALL reuse the
application's shared bottom-sheet/tray presentation (including its app-style
dismissal — see "App-style tray dismissal") rather than introducing a separate
drawer system, and SHALL also dismiss after a link is chosen. The secondary links
SHALL have a single source of truth shared between their desktop placement and the
mobile tray, so the same set of links is presented in both without divergent
markup; where the desktop placement shortens a visible label to fit, the tray SHALL
continue to show the full name. Support Development SHALL open the application's
own support ask over the current page rather than opening the project's marketing
site — see "In-app support ask" — and choosing it SHALL dismiss the actions tray
first, the way choosing Settings does. The menu SHALL be available whether or
not authentication is bypassed, so the secondary actions stay reachable on a phone;
only the Log out link SHALL be gated on authentication being enabled. On a
pointer/desktop screen the menu control and tray SHALL NOT be shown and the
secondary links SHALL render in the page header instead (see "Secondary navigation
in the desktop page header").

The topbar SHALL NOT be pinned to the viewport, so the menu control scrolls out of
view with it. This is deliberate: a phone already keeps the category tab bar and
the gallery toolbar permanently on screen, and a third pinned bar would cost more
of the viewport than the menu's occasional use justifies.

#### Scenario: Menu control presents an overflow affordance
- **WHEN** the topbar is rendered on a narrow screen
- **THEN** the menu control's glyph signifies "more actions" rather than a
  hamburger
- **AND** it carries an accessible name identifying it as the actions menu
- **AND** the tray it opens is headed as actions rather than as navigation

#### Scenario: Menu opens the navigation tray on a phone
- **WHEN** an authenticated user on a narrow screen activates the topbar menu
  control
- **THEN** a tray opens listing Poster Wall, Import from Plex, Orphans, Settings,
  Support Development, and Log out

#### Scenario: Settings opens as a tray from the actions tray
- **WHEN** a user on a narrow screen chooses Settings from the actions tray, on the
  gallery
- **THEN** the actions tray dismisses and the settings screen opens as a tray over
  the current page
- **AND** the page behind it is not navigated away from
- **AND** the tray uses the taller presentation reserved for a tray holding a whole
  page

#### Scenario: The connection opens as a tray from the actions tray
- **WHEN** a user on a narrow screen chooses the Plex connection status from the
  actions tray, on the gallery
- **THEN** the actions tray dismisses and the connection screen opens as a tray
  over the current page
- **AND** the page behind it is not navigated away from
- **AND** the tray uses the taller presentation reserved for a tray holding a whole
  page, and dismisses by the same gestures as every other tray

#### Scenario: The connection tray reports the connection as it is now
- **WHEN** a user opens the connection tray, dismisses it, and opens it again
- **THEN** the tray's contents are fetched afresh on each open rather than reused
  from the first

#### Scenario: Disconnecting from the tray leaves the gallery
- **WHEN** a user disconnects from Plex from within the connection tray
- **THEN** the browser navigates to the connection screen
- **AND** the confirmation that the connection was forgotten is shown there

#### Scenario: Saving from the settings tray reloads the page beneath it
- **WHEN** a user saves valid settings from the settings tray
- **THEN** the tray closes and the page is reloaded
- **AND** the reloaded page reflects the settings just saved
- **AND** it carries the same saved-settings confirmation the settings page gives

#### Scenario: An invalid save keeps the tray open
- **WHEN** a user saves settings from the tray and the submission fails validation
- **THEN** the tray stays open showing the errors against the fields they belong to
- **AND** the page behind the tray is neither reloaded nor navigated away from

#### Scenario: Settings opens as a page from the tray
- **WHEN** a user on a narrow screen chooses Settings from the actions tray, on a
  page that hosts no settings tray of its own — Import from Plex, or Orphaned
  posters
- **THEN** the actions tray dismisses and the settings page is opened
- **AND** this is the fallback rather than the ordinary case: Import from Plex and
  Orphans behave the same way on those pages

#### Scenario: The connection opens as a page where no tray hosts it
- **WHEN** a user on a narrow screen chooses the connection status on a page that
  hosts no connection tray of its own, or a user on a pointer/desktop screen
  chooses it anywhere
- **THEN** the connection screen is opened by navigating to it
- **AND** this is the same fallback Import from Plex, Orphans and Settings take

#### Scenario: The settings page remains reachable in its own right
- **WHEN** a user opens `/settings` directly, or reaches Settings from a
  pointer/desktop screen
- **THEN** the settings screen is presented as its own page
- **AND** the tray is an alternative presentation of that page rather than a
  replacement for it

#### Scenario: Tray shows full names even where the header shortens them
- **WHEN** the menu tray is opened on a narrow screen
- **THEN** each link shows its full name, regardless of any shortened label the
  desktop header presents for the same link

#### Scenario: Support Development opens the support ask in place
- **WHEN** a user on a narrow screen chooses Support Development from the actions
  tray
- **THEN** the actions tray dismisses and the support ask opens as a tray over the
  current page
- **AND** no new browsing context is opened and the page they were on is left in
  place
- **AND** this holds on every page that renders the tray, not only the gallery

#### Scenario: Tray dismisses
- **WHEN** the menu tray is open and the user taps the backdrop, presses Escape,
  or chooses one of its links
- **THEN** the tray closes

#### Scenario: Menu control scrolls away with the topbar
- **WHEN** a user on a narrow screen scrolls down a page
- **THEN** the topbar and its menu control scroll out of view rather than
  remaining pinned to the viewport

#### Scenario: Menu is hidden on desktop
- **WHEN** the app is viewed on a pointer/desktop-width screen
- **THEN** the topbar menu control and its tray are not shown and the secondary
  navigation renders in the page header

#### Scenario: Menu is present even when auth is bypassed
- **WHEN** an authenticated-optional install runs with authentication bypassed
- **THEN** the phone menu still opens the secondary actions, but the tray omits
  the Log out link
- **AND** the Support Development entry is still present

#### Scenario: Menu is absent on pages with no navigation
- **WHEN** a page renders without any navigation (for example the login page,
  which overrides the navigation region)
- **THEN** no menu control is shown

### Requirement: Secondary navigation in the desktop page header
On a pointer/desktop screen the shared layout SHALL present the application's
secondary navigation — Poster Wall, Import from Plex, Orphans, Settings, Support
Development, and Log out — in the page header, rather than inside any single
page's own content. Because the header is shared, these actions SHALL therefore be
reachable from every page that renders navigation, not only the gallery, matching
the reach the menu tray already provides on a narrow screen. A page that renders
no navigation at all (the login page) SHALL continue to show none.

These actions SHALL be presented in two tiers: a bar carrying the actions that
operate on the poster library — Poster Wall, Import from Plex, and Orphans —
followed by a single overflow menu control holding the rest, and then the Plex
connection status. The overflow menu SHALL hold Settings, Support Development, and
Log out: configuration, the support ask, and the session exit, none of which is
part of managing posters. The header's contents are aligned to the content column
rather than the viewport, and share that width with a brand of unbounded length, so
six labelled actions plus a status do not reliably fit; the split is what keeps the
bar within its width at any site title rather than only at short ones.

Support Development SHALL open the application's own support ask as a dialog over
the current page — see "In-app support ask" — rather than navigating or opening a
new browsing context, and choosing it SHALL dismiss the overflow menu. It is
therefore never a page one can be viewing: it SHALL NOT be markable as the current
destination, and SHALL NOT cause the overflow control to be marked as current.

The Plex connection status SHALL remain in the bar rather than move into the
overflow menu. It is a reading rather than a destination, and a reading that has to
be opened is not one.

The overflow control SHALL use the same "more actions" glyph the narrow-screen menu
button uses, so a single affordance means the same thing at both widths, and SHALL
carry an accessible name identifying what it opens, along with its expanded state.
Its menu SHALL be dismissable by pressing Escape and by activating anything outside
it. Dismissing it with Escape SHALL return focus to the control, because the
keyboard user has nowhere else to be; dismissing it by activating something else
SHALL NOT, because focus belongs to whatever was activated. The menu SHALL present
its entries with their full names rather than the shortened labels the bar may use,
matching the narrow-screen tray.

The actions SHALL be presented consistently with one another as icon-and-label
controls, drawing on the same icon set used by the menu tray. Log out SHALL be
presented in the same form as the others rather than as a plain text link, so the
group reads as one set of actions. Support Development SHALL likewise keep that
form despite opening an overlay rather than a page, so what changes is where it
leads and not how it reads. Log out SHALL remain gated on authentication
not being bypassed; the remaining actions SHALL be shown regardless.

Where the header is too narrow to present labels beside the brand — which is
user-configurable and therefore of unbounded width — the actions SHALL fall back
to their icons alone, identified by the application's custom tooltips. Each
action's full name SHALL remain its accessible name at every width, so the visible
label may shorten but what assistive technology announces SHALL NOT. This fallback
SHALL continue to apply to the bar alongside the overflow split rather than being
replaced by it.

Where one of these actions targets the page currently being viewed, it SHALL be
marked as the current page and SHALL NOT be presented as a live link to itself.
Where that action sits inside the overflow menu, the overflow control SHALL also be
marked as current, so that hiding an entry behind a click does not hide from the
user that they are already on it.

The header SHALL NOT be pinned to the viewport on any screen, so these actions
scroll out of view with it. This is deliberate on desktop for the same reason it
is on a phone: the gallery's own pinned controls are the surface that earns the
permanent space, and a second pinned bar would cost more of the viewport than
these occasional destinations justify. The overflow menu SHALL nonetheless be drawn
above the page's own pinned controls while it is open, since it opens downward over
the content region they occupy.

#### Scenario: Secondary actions render in the header on desktop
- **WHEN** a page that renders navigation is viewed on a pointer/desktop-width
  screen
- **THEN** Poster Wall, Import from Plex, and Orphans are presented in the header bar
  as icon-and-label actions, followed by an overflow control and the Plex connection
  status
- **AND** Settings, Support Development, and Log out are presented inside the menu the
  overflow control opens
- **AND** Log out is presented in the same form as the others rather than as a
  plain text link

#### Scenario: The overflow menu opens and dismisses
- **WHEN** a user on a pointer/desktop-width screen activates the overflow control
- **THEN** a menu opens listing Settings, Support Development, and Log out under their
  full names
- **AND** the control reports that it is expanded
- **AND** pressing Escape closes the menu and returns focus to the control
- **AND** activating anything outside the menu closes it without taking focus back
  from what was activated

#### Scenario: Support Development opens the support dialog from the overflow menu
- **WHEN** a user on a pointer/desktop-width screen chooses Support Development
  from the overflow menu
- **THEN** the overflow menu closes and the support ask opens as a centred dialog
  over the current page
- **AND** no navigation occurs and no new browsing context is opened

#### Scenario: Support Development is never the current destination
- **WHEN** the header is rendered on any page
- **THEN** Support Development is presented as an action rather than as a current
  page, on every page
- **AND** the overflow control is not marked as current on its account

#### Scenario: The overflow menu draws above the page's pinned controls
- **WHEN** the overflow menu is open over a page whose own controls are pinned below
  the header
- **THEN** the menu is drawn above them rather than behind them

#### Scenario: Secondary actions are reachable from every page with navigation
- **WHEN** a user on a pointer/desktop-width screen is on the Import from Plex or
  Orphaned posters page
- **THEN** the secondary actions are available in the header, without returning to
  the gallery first

#### Scenario: The current destination is marked rather than linked
- **WHEN** a user on a pointer/desktop-width screen is viewing a page that one of
  the header actions targets
- **THEN** that action is marked as the current page and does not act as a link to
  the page already being viewed

#### Scenario: The overflow control is marked when it holds the current destination
- **WHEN** a user on a pointer/desktop-width screen is viewing a page targeted by an
  action inside the overflow menu
- **THEN** the overflow control itself is marked as current
- **AND** the action inside the menu is still marked as current and does not act as a
  link to the page already being viewed

#### Scenario: Labels give way to icons on a narrow desktop window
- **WHEN** the viewport is too narrow to fit the labelled actions beside the brand,
  but is wider than a narrow (phone-width) screen
- **THEN** the bar's actions render as icons alone, identified by the application's
  custom tooltips
- **AND** the overflow control and its menu are unaffected, the control having no
  label to drop and the menu showing full names at every width

#### Scenario: Accessible names do not shorten with the labels
- **WHEN** the header actions are rendered at any width, whether labelled, shortened,
  or icon-only
- **THEN** each action's accessible name is its full name

#### Scenario: Log out follows the authentication setting
- **WHEN** an install runs with authentication bypassed
- **THEN** the header presents the other secondary actions but omits Log out, which is
  omitted from the overflow menu it sits in

#### Scenario: Header actions scroll away with the header
- **WHEN** a user on a pointer/desktop-width screen scrolls down a page
- **THEN** the header and its actions scroll out of view rather than remaining
  pinned to the viewport

### Requirement: In-app support ask
The application SHALL present its request for financial support as an overlay over
the page the user is already on, rather than by sending them to the project's
marketing site. The ask is one mark, one heading, one paragraph and one button —
small enough to be answered where it is made, and small enough that a page load
spent on it is a page load the user did not ask for. Reading it SHALL leave the
user exactly where they were, with nothing to navigate back from.

The overlay SHALL be available from every page that renders navigation, and SHALL
NOT depend on any page's own interactive state. Its content is fixed text and a
fixed link, so unlike the trays that hold Import from Plex, Orphans and Settings
it SHALL NOT fetch anything, and SHALL NOT fall back to navigating on a page that
cannot host it — there is no such page.

The overlay SHALL hold: a heart mark drawn from the application's icon set,
matching the one the Support Development navigation entry already wears; a heading
naming the surface; the project's support copy, stating that Marquee is free and
always will be and inviting a contribution to ongoing development; and a single
accented button labelled "Buy me a coffee" linking to the project's Buy Me a
Coffee page. That button SHALL open in a new browsing context — the payment page
is genuinely elsewhere, and it is the only thing in the overlay that leaves the
app.

The button's label SHALL name where it goes. It previously read "Hard drive fund",
a callback to the joke in the paragraph above it, which meant the one control in
the overlay described the maintainer's motive rather than the user's next step —
and a user who skipped the paragraph, as a user reading a dialog reasonably may,
met a button that named nothing they could act on. The paragraph keeps the joke;
the button does not carry it. This is an instance of the existing rule that a
label states its action, not a fact peculiar to this overlay, and it is why the
label is not free to drift back toward a private reference.

The heading SHALL be the name the navigation entry uses — "Support Development" —
and the overlay's accessible name SHALL be that same string. This is an instance
of the naming rule rather than a fact about this overlay: the entry and the
overlay are declared in different templates, so the name is stated in each and
they are free to drift. They have drifted once. The overlay previously read
"Support development" while the entry that opened it read "Support Development",
which a keyboard user met as a different name announced one gesture after they
chose the first. The agreement SHALL therefore be asserted by comparing the two
rendered strings, not by quoting the expected spelling twice.

The button's label is a different kind of string and is asserted differently. It
is not a surface name, so it is sentence case and is stated in exactly one place —
the overlay template — with nothing to agree with. Quoting it in a test is
therefore safe in the way quoting the heading is not.

The mark SHALL be presented with the heading rather than as an element of its own
above the copy. The project site centres its version of this ask, but the site's
card has no title bar and its heading is therefore the top of the composition;
an overlay's heading sits in a head beside the close control, so a mark centred
beneath that head belongs to neither the heading it names nor the copy it sits
above.

Activating the button SHALL also dismiss the overlay. The payment page opens
alongside the current page rather than replacing it, so an overlay left standing
is one the user returns from their contribution to find still asking for it. This
matches how the application already treats a destination that opens in a new
browsing context: the actions tray dismisses itself when Poster Wall is chosen.

The overlay SHALL use the application's shared dialog presentation and therefore
SHALL take the two forms that presentation already gives: on a pointer/desktop
screen a centred dialog with its own close control, and on a narrow screen an
app-style bottom tray with a grab handle, dismissable by the drag gesture, the
backdrop and Escape like every other tray. It SHALL NOT introduce a second overlay
system to achieve this.

The overlay SHALL be dismissable without contributing, by every means the shared
presentation offers, and dismissing it SHALL leave the page beneath it untouched —
not reloaded, not navigated, not scrolled.

The overlay SHALL declare itself a dialog and SHALL be focus-managed on the same
terms as every other overlay in the application: focus moves onto it when it opens
and returns to the control that opened it when it closes.

#### Scenario: The support ask opens over the current page

- **WHEN** a user activates Support Development from the desktop header's overflow
  menu or from the narrow-screen actions tray
- **THEN** the support ask opens as an overlay over the page they were on
- **AND** no navigation occurs and no new browsing context is opened
- **AND** the page beneath it is left in place

#### Scenario: The support ask holds the ask and one way to answer it

- **WHEN** the support overlay is open
- **THEN** it shows the heart mark, the heading "Support Development", the
  project's support copy, and a "Buy me a coffee" button
- **AND** that button links to the project's Buy Me a Coffee page and opens it in a
  new browsing context
- **AND** the mark is presented with the heading rather than as a separate element
  above the copy

#### Scenario: The button names its destination rather than the joke above it

- **WHEN** the support overlay's call to action is read on its own, without the
  paragraph above it
- **THEN** its label says what activating it does — it names the payment
  destination, not the maintainer's reason for asking
- **AND** the label "Hard drive fund" no longer appears anywhere in the
  application, its templates, or its tests

#### Scenario: The overlay is named what the entry that opens it is named

- **WHEN** the support overlay's heading and its dialog accessible name are read
  from the rendered page
- **THEN** both equal the label of the navigation entry that opens it
- **AND** editing either the entry's label or the overlay's name alone fails a test

#### Scenario: Contributing dismisses the ask

- **WHEN** a user activates the "Buy me a coffee" button
- **THEN** the payment page opens in a new browsing context
- **AND** the overlay closes rather than remaining over the page behind it

#### Scenario: Presented as a dialog on desktop and a tray on a phone

- **WHEN** the support overlay is opened on a pointer/desktop-width screen
- **THEN** it is presented as a centred dialog carrying its own close control
- **WHEN** it is opened on a narrow screen
- **THEN** it is presented as an app-style bottom tray carrying a grab handle
- **AND** it names itself the same way at both widths

#### Scenario: The support ask is dismissed without contributing

- **WHEN** the support overlay is open and the user activates its close control,
  taps the backdrop, presses Escape, or drags the tray down on a narrow screen
- **THEN** the overlay closes
- **AND** the page beneath it is neither reloaded nor navigated away from

#### Scenario: The support ask is reachable from every page with navigation

- **WHEN** a user is on the Import from Plex page or the Orphaned posters page, at
  any width
- **THEN** Support Development still opens the overlay in place rather than
  navigating
- **AND** this holds without the page providing anything of its own

#### Scenario: Focus is managed like every other overlay

- **WHEN** a keyboard user opens the support overlay
- **THEN** focus moves onto the dialog and its name is announced
- **AND** the name announced is the one the entry they activated used
- **WHEN** they dismiss it
- **THEN** focus returns to the control they opened it from

### Requirement: Sign in to Plex from the application
The system SHALL let a visitor sign in to Plex from within the application using
Plex's PIN authorization flow, and SHALL treat that sign-in as the way to log in
to Marquee. This is the only way to supply a Plex credential and the only way to
obtain a session. It SHALL be reachable without an existing session.

The flow SHALL open Plex's own sign-in page in a separate browser window and
poll for completion, rather than relying on a redirect back to Marquee. Marquee
therefore never needs to know its own externally reachable URL, and the flow
works unchanged behind a reverse proxy.

Closing that window SHALL end the wait. Nothing in the authorization request's
own state records that the user walked away — it stays pending at Plex until it
expires — so a flow that watched only the request would leave the control
reporting that it was waiting for Plex until the request's full lifetime elapsed.
The interface SHALL notice the window has gone and say so instead.

It SHALL still let the poll answer first, because Plex invites the user to close
the window once they have approved, so a close can arrive moments after a
successful approval. An approved sign-in SHALL therefore complete normally even
if the window is closed while it is being confirmed.

The system SHALL identify itself to Plex with a client identifier that is
generated once and persists across restarts, so that repeated sign-ins do not
accumulate duplicate device entries in the user's Plex account.

The system SHALL accept only the Plex account that owns the configured server,
and SHALL refuse any other, storing nothing and creating no session. Ownership
SHALL be established using the token being offered when nothing has been
recorded yet, because the check runs at the one moment no token is stored —
deciding it from stored configuration would refuse every first connection. Plex
prevents an unprivileged account from altering the library, but not from
deleting posters here — and a poster that never reached Plex has no upstream copy
to restore. Where ownership cannot be established the sign-in SHALL be refused,
because a check that passes when it cannot run is not a check. The refusal SHALL
NOT name the owner, who is by definition not the person reading it.

A successful sign-in SHALL store the token it was verified with and create a
session, whether or not a token was already stored. Signing in again is how a
user replaces a token they revoked in their Plex account; keeping the stored one
would leave that install unable to reach Plex with no action left to take. Only
a refusal leaves an existing connection untouched.

A refusal SHALL identify which of the two things went wrong: reaching the Plex
server, or the account that was used. Both refuse and store nothing, so they are
identical in effect and opposite in remedy — one is fixed in the compose file,
the other by signing in as somebody else. Reporting an unreachable server as an
ownership verdict tells the owner their own account is not theirs, and sends
them to the one place that is working.

This distinction is load-bearing now that signing in is also how Marquee is
entered. An install whose configured address is wrong cannot establish ownership,
and the screen that explains the address is the screen the visitor is already
looking at. A refusal that does not name the address setting leaves no way to
learn what is wrong.

The distinction SHALL follow what the server did, not why Marquee wanted to ask.
A server that answers and refuses the token has given an ownership answer: the
account has no access to it. A server that does not answer at all has given
none, and SHALL be reported as unreachable, naming the server address and the
server itself as what to check.

Where the ownership check fails because plex.tv cannot be reached, the system
SHALL report Plex as unavailable rather than as an ownership verdict. Nothing
about the account has been learned, so nothing about the account may be claimed.

#### Scenario: Successful sign-in
- **WHEN** the owner completes a sign-in on an install that already has a token
- **THEN** the system creates an authenticated session and takes the user into
  the application
- **AND** the token it was verified with replaces the stored one

#### Scenario: Signing in again replaces a revoked token
- **WHEN** the owner signs in on an install whose stored token has been revoked
  in their Plex account
- **THEN** the newly approved token replaces the stored one

#### Scenario: The first sign-in succeeds with nothing stored
- **WHEN** the owner signs in on an install that has no token stored yet
- **THEN** the system establishes ownership from the token being offered, not
  from stored configuration
- **AND** stores the token and creates an authenticated session

#### Scenario: An account that does not own the server is refused
- **WHEN** the approving Plex account does not own the configured server
- **THEN** the system stores no token, creates no session, and reports that the
  account does not own it
- **AND** any previously stored token is left untouched

#### Scenario: Ownership that cannot be established is refused
- **WHEN** the server does not report an owner, or the account behind the token
  cannot be identified
- **THEN** the system refuses the sign-in rather than treating it as permitted

#### Scenario: An unreachable server is not reported as an ownership failure
- **WHEN** the configured server address is wrong, the Plex server is not
  running, or the network between them refuses the connection
- **THEN** the system reports that it could not reach the Plex server
- **AND** it does not report that the account does not own the server
- **AND** the message names the server address setting and the server itself as
  what to check
- **AND** no token is stored and no session is created

#### Scenario: A mistyped address explains itself on the login screen
- **WHEN** a first sign-in is attempted on an install whose configured server
  address cannot be reached
- **THEN** the screen the visitor is on names `PLEX_SERVER_URL` as what to check

#### Scenario: A server that refuses the token is an ownership answer
- **WHEN** the configured server answers the ownership request by rejecting the
  token as unauthorised
- **THEN** the system reports that the account does not own the server, rather
  than reporting the server as unreachable

#### Scenario: plex.tv being unavailable is not an ownership verdict
- **WHEN** the account behind the token cannot be identified because plex.tv
  cannot be reached
- **THEN** the system reports that Plex is unavailable
- **AND** it does not report that the account does not own the server
- **AND** no token is stored

#### Scenario: The refusal does not identify the owner
- **WHEN** a sign-in is refused because the account does not own the server
- **THEN** the message does not disclose the owner's account

#### Scenario: Sign-in not completed
- **WHEN** the user closes the Plex window without approving, or the
  authorization request expires
- **THEN** the system stores no token, creates no session, and reports that
  sign-in did not complete
- **AND** any previously stored token is left untouched

#### Scenario: Closing the window ends the wait promptly
- **WHEN** the user closes the Plex window without approving
- **THEN** the interface stops reporting that it is waiting for Plex, rather than
  waiting for the authorization request to expire

#### Scenario: Closing the window just after approving still completes
- **WHEN** the user approves the request and closes the Plex window before the
  approval has been confirmed
- **THEN** the sign-in completes normally

#### Scenario: A blocked popup is not treated as abandonment
- **WHEN** the browser blocks the Plex window and the user follows the offered
  link instead
- **THEN** the interface keeps waiting for the approval

#### Scenario: Scheduled import uses the stored token
- **WHEN** a token was obtained by signing in
- **THEN** the scheduled auto-import authenticates to Plex with the stored token

#### Scenario: Signing out
- **WHEN** an authenticated user disconnects from Plex
- **THEN** the system removes the stored token and reports Plex as not connected

### Requirement: The stored Plex token is never disclosed
The system SHALL NOT render a Plex token into any page, response body, or log
entry. The connection is described by the name of the connected server, never by
the credential.

An in-progress sign-in SHALL be bound to the session that started it, so that
one browser session cannot complete or claim an authorization request begun by
another.

#### Scenario: Token absent from the connection screen
- **WHEN** any connection state renders
- **THEN** the page contains no Plex token

#### Scenario: Authorization request is not transferable
- **WHEN** a session polls an authorization request that a different session
  started
- **THEN** the system refuses it and stores no token

#### Scenario: Sign-in details stay out of the log
- **WHEN** a sign-in succeeds or fails
- **THEN** no log entry contains the token

### Requirement: A Plex connection is required to use the application
The system SHALL require a connected Plex server before any route that depends
on one may be used, redirecting to the connection screen until Plex is
connected.

Signing in is what satisfies both this gate and authentication, so a new
installation asks for one thing rather than two in sequence. Where a visitor has
neither a session nor a connection, both gates send them to the same screen, and
one sign-in clears both.

Both paths to the connection screen, the routes that start and poll a sign-in,
the logout route, the health endpoint, the web app manifest, static assets, and
the Poster Wall SHALL remain reachable while Plex is not connected. The wall is
exempt because it is specified to run unattended without anyone signing in; a
gate in front of it would break that.

#### Scenario: Gallery is unreachable until Plex is connected
- **WHEN** an authenticated user requests the gallery while Plex is not
  connected
- **THEN** the system redirects to the connection screen

#### Scenario: Connecting releases the gate
- **WHEN** a visitor with no session signs in to Plex on an install with no
  stored token
- **THEN** the previously gated routes are served normally
- **AND** the user is taken to the gallery with a confirmation, rather than left
  on the connection screen

#### Scenario: Authentication comes first
- **WHEN** an unauthenticated visitor requests a gated route while Plex is not
  connected
- **THEN** the system sends them to the sign-in path rather than the connection
  path

#### Scenario: Each gate uses the path that names what is missing
- **WHEN** an unauthenticated visitor requests a gated route, connected or not
- **THEN** the system sends them to the sign-in path

#### Scenario: A signed-in visitor with no connection is sent to the connection path
- **WHEN** an authenticated visitor requests a gated route while Plex is not
  connected
- **THEN** the system sends them to the connection path

#### Scenario: The wall runs without a Plex connection
- **WHEN** the poster wall is requested while Plex is not connected
- **THEN** the system serves it rather than redirecting

#### Scenario: Health stays reachable
- **WHEN** the health endpoint is requested while Plex is not connected
- **THEN** the system serves it

### Requirement: Plex failures name the applicable remedy
When a Plex request fails, the system SHALL describe a remedy the user can act
on. Because a Plex credential can only come from signing in, a rejected
credential SHALL direct the user to sign in to Plex again, and no message SHALL
instruct the user to check an environment variable that is no longer read.

This applies wherever a Plex operation can fail, including sending a poster to
Plex, fetching one from it, importing, detecting orphans, and the scheduled
auto-import.

#### Scenario: Rejected credential
- **WHEN** Plex rejects the credential
- **THEN** the message advises signing in to Plex again and offers a way to do so

#### Scenario: No message names the obsolete variable
- **WHEN** any Plex failure is reported
- **THEN** the message does not instruct the user to check `PLEX_TOKEN`

#### Scenario: Server unreachable
- **WHEN** the Plex server cannot be reached
- **THEN** the message names the server address as the thing to check

### Requirement: Transient confirmations clear themselves
A flash message confirming something the user just did SHALL disappear on its
own after a few seconds. Messages reporting a failure or a caveat SHALL remain
until the page changes, because they carry a reason the user has to read and one
that vanishes mid-sentence is worse than none.

#### Scenario: A success message clears itself
- **WHEN** a success flash renders
- **THEN** it is removed from the page a few seconds later

#### Scenario: A failure message stays
- **WHEN** an error or warning flash renders
- **THEN** it remains until the user navigates away

### Requirement: The Plex connection and the login read as different things
Signing in to Plex is now how Marquee is entered, so the interface SHALL describe
the way in using Plex's own words. The vocabulary rule applies to leaving, where
two genuinely different actions remain and a wrong guess costs the user
something.

The interface SHALL describe ending the user's Marquee session as logging out,
and forgetting the Plex connection as disconnecting, and SHALL NOT use one set of
words for the other.

What each leaves behind SHALL be stated where both are offered together — the
connection screen — rather than on the controls themselves. Logging out is
reached from every page and is two words; loading it with an explanation of
something the user is not asking about makes the most-used control the largest
one on screen. The screen where the two are weighed against each other is where
the difference is worth spelling out.

The interface SHALL NOT present logging out as revoking Marquee's access to Plex.
Once the way in is called signing in to Plex, that is the reading a user arrives
at unaided, and it is wrong — the stored token survives logging out deliberately,
so that unattended imports keep working.

#### Scenario: The way in uses Plex's words
- **WHEN** the screen offers the action that both logs the user in and connects
  Plex
- **THEN** it describes it as signing in to Plex

#### Scenario: Connection controls use connection words
- **WHEN** the interface offers to leave the Plex connection
- **THEN** the control says disconnect rather than sign out

#### Scenario: The application's own session keeps its own words
- **WHEN** the interface offers to end the user's Marquee session
- **THEN** it says log out

#### Scenario: The two exits keep their own words
- **WHEN** the interface offers to end the user's Marquee session and to forget
  the Plex connection
- **THEN** the first says log out and the second says disconnect

#### Scenario: The screen offering both says what each leaves behind
- **WHEN** the connection screen offers disconnecting
- **THEN** it states that scheduled imports stop with it
- **AND** it states that logging out does neither

#### Scenario: The log out control is just the action
- **WHEN** the log out control renders in the navigation
- **THEN** it names the action and does not explain what survives it

#### Scenario: Logging out is not described as revoking Plex access
- **WHEN** logging out is offered or confirmed
- **THEN** the interface does not claim that it disconnects Plex or revokes
  Marquee's access to it

### Requirement: Later logins do not depend on the Plex server
The system SHALL record the owner it verified when a Plex sign-in succeeds, and
SHALL use the recorded value to decide later logins rather than asking the Plex
server again. plex.tv is still asked which account approved the request; the
answer is compared against what was recorded.

Ownership is established by asking the user's own Plex server who owns it. That
is correct when no token is stored and the candidate token is the only one there
is. As a check on every login it would make logging in depend on the user's Plex
server being reachable, so a server reboot would lock the owner out of Marquee —
where today it only prevents sending posters, and the rest of the application
still works.

Where no owner has been recorded — an install connected before this was
specified — the system SHALL perform the full check against the server and record
the result, so the first login after upgrading behaves exactly like a first
connection.

The recorded owner SHALL be held with the connection rather than in the database,
which is specified as a cache of Plex data that is safe to delete. Losing it
SHALL cost only the next login's server round trip, never access.

#### Scenario: A later login does not contact the Plex server
- **WHEN** the owner signs in on an install that has already recorded its owner
- **THEN** the system decides the sign-in without asking the Plex server who owns
  it

#### Scenario: The owner can log in while the Plex server is down
- **WHEN** the owner signs in while the configured Plex server cannot be reached,
  on an install that has already recorded its owner
- **THEN** the system creates an authenticated session

#### Scenario: A non-owner is still refused against the recorded owner
- **WHEN** an account that is not the recorded owner completes a sign-in
- **THEN** the system refuses it and creates no session

#### Scenario: An install with no recorded owner performs the full check
- **WHEN** the owner signs in on an install that has a token but no recorded
  owner
- **THEN** the system asks the Plex server who owns it, accepts the sign-in, and
  records the owner

### Requirement: An outstanding authorization request is reused
While a session's authorization request is unexpired, the system SHALL return
that request rather than asking Plex for a new one. A session SHALL hold at most
one outstanding authorization request.

Starting a sign-in is reachable without a session and is the only unauthenticated
action that causes an outbound request to plex.tv, holding a worker for the
duration of that round trip. Minting a new request per call would multiply every
repeated attempt into a plex.tv call and a parked worker.

This also removes a defect visible in ordinary use: activating the sign-in
control twice creates two authorization requests and abandons the first, so the
window the user is looking at is no longer the one being polled.

#### Scenario: Repeated starts return the same request
- **WHEN** a session starts a sign-in twice while the first request is unexpired
- **THEN** the second returns the same authorization request
- **AND** no second request is created at Plex

#### Scenario: An expired request is replaced
- **WHEN** a session starts a sign-in after its previous request has expired
- **THEN** the system creates a new authorization request

#### Scenario: Separate sessions get separate requests
- **WHEN** two different sessions each start a sign-in
- **THEN** each holds its own authorization request

### Requirement: The Plex connection is shown as a status, not a destination
The interface SHALL carry the state of the Plex connection in its navigation for
a signed-in user, naming the connected server or reporting that Plex is not
connected. It SHALL NOT present the connection screen as an ordinary destination
alongside the poster actions.

The connection screen is somewhere a user goes once. Listing it beside Import and
Orphans presented it as a place to go, when what is worth carrying on every page
is whether Marquee can still reach Plex.

The status SHALL link to the connection screen, because that screen is the only
place disconnecting is offered and removing the link would leave the action
reachable only by typing a URL.

On a narrow touch screen the status SHALL open that screen as a tray over the
current page wherever a tray can host it, rather than navigating — the same
treatment Import from Plex, Orphans and Settings receive, and specified with them
under "App-wide mobile actions menu and its destinations". Reading which server
Marquee is talking to is a glance, and it was the last entry in the navigation
that charged a page load and a "Back to gallery" link for one. Where no tray can
host it the status SHALL navigate to the screen as before, so the link is never
inert.

The status SHALL carry one destination and one meaning at every width: the tray
is a second presentation of the connection screen, not a different place, and the
status SHALL NOT offer to change the connection itself.

It SHALL be presented differently from the navigation actions rather than as one
more of them. Every action in that bar is a labelled control carrying a glyph, so
a status wearing the same shape reads as another place to go — which is the thing
this replaced. The state indicator SHALL be what identifies it, and it SHALL NOT
carry an icon of its own.

The state SHALL NOT be conveyed by colour alone: the status SHALL carry a text
description of the condition for assistive technology and where labels are
hidden.

Reporting the status SHALL NOT contact Plex. It renders on every page, and a
reachability probe there would stall the whole application whenever the server
was down — the same reason the connection gate reads configuration only. Opening
the connection screen, as a page or as a tray, is a different matter: that screen
exists to describe the connection, so it asks.

The name it reports SHALL therefore be recorded when the connection is
established, not looked up when it is displayed. The server names itself in the
response the ownership check already reads, so a sign-in learns it at no extra
cost. Where no name has been recorded the status SHALL report the connection as
connected rather than naming anything.

#### Scenario: Connected names the server
- **WHEN** a signed-in user views any page with navigation while Plex is connected
- **THEN** the navigation shows the connected server's name

#### Scenario: The server is named without opening the connection screen
- **WHEN** a user signs in and goes straight to the gallery
- **THEN** the navigation already names the connected server

#### Scenario: An unnamed connection still reports itself as connected
- **WHEN** the status renders while Plex is connected but no server name has been
  recorded
- **THEN** it reports the connection as connected rather than naming anything

#### Scenario: Disconnected is reported as such
- **WHEN** a signed-in user views a page with navigation while Plex is not
  connected
- **THEN** the navigation reports that Plex is not connected

#### Scenario: The status is the way to the connection screen
- **WHEN** the status renders
- **THEN** it links to the connection screen

#### Scenario: The status opens the connection as a tray on a phone
- **WHEN** a signed-in user on a narrow touch screen activates the status on a
  page that can host the connection tray
- **THEN** the connection screen opens as a tray over that page
- **AND** the page behind it is not navigated away from

#### Scenario: The status still navigates where no tray can host it
- **WHEN** a signed-in user activates the status on a pointer/desktop screen, or
  on a page that hosts no connection tray
- **THEN** the browser navigates to the connection screen

#### Scenario: The connection is not listed among the poster actions
- **WHEN** the navigation renders
- **THEN** it offers no ordinary navigation item for the connection screen

#### Scenario: The status is not shaped like a navigation action
- **WHEN** the status renders
- **THEN** it carries no icon
- **AND** it does not take the presentation the navigation actions use

#### Scenario: The condition is available as text
- **WHEN** the status renders in either state
- **THEN** its accessible name states whether Plex is connected

### Requirement: Starting a sign-in is rate limited by the web server
The image SHALL ship a web server configuration that limits how often the route
that starts a sign-in may be requested. The limit SHALL be enforced before the
request reaches the application, because what it protects — the worker pool and
the store of sessions — is consumed by the request arriving at all.

The limit SHALL be coarse. It SHALL NOT attempt to identify individual clients,
and no configuration for trusting forwarded client addresses SHALL be introduced.
Behind a reverse proxy the limit degrades to one shared allowance, which is
acceptable because a 30-day sliding session makes the login route one a
legitimate user reaches roughly never; being refused there costs an established
session nothing.

The limit SHALL be generous enough that a person signing in, failing, and trying
again is never refused.

#### Scenario: Ordinary sign-in is never refused
- **WHEN** a user starts a sign-in, abandons it, and starts another
- **THEN** neither request is refused by the limit

#### Scenario: The limit is enforced ahead of the application
- **WHEN** requests to start a sign-in exceed the configured rate
- **THEN** the excess is refused without reaching the application

### Requirement: Sign-in and connection screen
The system SHALL provide one screen that is both where a visitor logs in and
where the Plex connection is managed. It SHALL be the only place the Plex
connection is managed; no other page SHALL offer to change it.

The screen SHALL be addressed by two paths: one that names signing in, reachable
without a session, and one that names the connection, requiring one. Each SHALL
redirect to the other when the visitor is in the wrong state, so that neither can
be reached showing something its path does not name. A URL that misdescribes what
it is showing reads as a fault, and "log in" is what a visitor without a session
needs to see.

The authentication gate SHALL send a visitor to the sign-in path and the
connection gate to the connection path. The connection gate runs inside the
authentication one, so anyone it turns away already has a session.

The screen SHALL offer a single action to a visitor who is not signed in:
signing in to Plex. Because that action is both the login and the connection,
presenting them as two choices would ask the user to pick between two names for
one thing.

When connected and signed in, the screen SHALL name the connected server using
the friendly name reported by the Plex server itself, and SHALL NOT display the
Plex account identifier, which is an email address. Where the name cannot be
obtained the screen SHALL still report that Plex is connected.

The screen SHALL offer disconnecting only to a signed-in user, and SHALL state
what disconnecting costs: that Marquee stops working until someone signs in
again, that scheduled imports stop, and that the Poster Wall keeps the posters
already imported but stops reporting what is playing. Naming the action alone
tells a user none of that, and the wall is the part they are least likely to
predict — it is specified to run unattended, so nobody is watching the screen
where the consequence appears.

The two exits SHALL be contrasted by naming each of them, rather than describing
one and referring to the other. A reader should not have to hold two consequences
in mind and map a pronoun back onto them to learn which action does what.

Because a Plex address cannot be supplied by signing in, the screen SHALL
distinguish a missing server address from a missing credential and say that the
address must be set in the environment.

When a `PLEX_TOKEN` variable is present in the environment, the screen SHALL
state that it is no longer used and that signing in replaces it, so that an
install disconnected by upgrading explains itself.

When `AUTH_USERNAME`, `AUTH_PASSWORD`, or `AUTH_BYPASS` is present in the
environment, the screen SHALL state that they are no longer used and that
signing in to Plex is now how Marquee is entered. `AUTH_BYPASS` SHALL be called
out specifically, because an install running on it has no login at all today and
will begin demanding one; its operator needs to be told why rather than meeting
it as a fault.

#### Scenario: Connected and signed in
- **WHEN** a token is stored, the server address is set, and the user is signed
  in
- **THEN** the screen names the connected server and offers to disconnect
- **AND** offers a way back to the gallery

#### Scenario: One action when signed out
- **WHEN** the screen renders for a visitor with no session
- **THEN** it offers signing in to Plex and no other action

#### Scenario: The sign-in path is reachable without a session
- **WHEN** a visitor with no session requests the sign-in path
- **THEN** the system serves the screen

#### Scenario: A signed-in visitor is sent from the sign-in path to the connection path
- **WHEN** a visitor with a session requests the sign-in path
- **THEN** the system redirects them to the connection path

#### Scenario: A signed-out visitor is sent from the connection path to the sign-in path
- **WHEN** a visitor with no session requests the connection path
- **THEN** the system redirects them to the sign-in path

#### Scenario: No way back while the gate is up
- **WHEN** the screen renders while Plex is not connected
- **THEN** it offers no link to the gallery, which the gate would refuse

#### Scenario: Disconnecting states its cost
- **WHEN** the screen offers to disconnect
- **THEN** it states that Marquee stops working until someone signs in again,
  that scheduled imports stop, and that the Poster Wall stops reporting what is
  playing

#### Scenario: Both exits are named rather than one implied
- **WHEN** the screen describes what disconnecting and logging out leave behind
- **THEN** each is named as the subject of its own statement

#### Scenario: Server name unavailable
- **WHEN** the connected server's name cannot be read
- **THEN** the screen still reports that Plex is connected rather than failing

#### Scenario: Server address missing
- **WHEN** no Plex server address is configured
- **THEN** the screen says the address must be set in the environment
- **AND** does not present signing in as the remedy

#### Scenario: Obsolete environment token explained
- **WHEN** `PLEX_TOKEN` is set in the environment
- **THEN** the screen states that it is no longer used and that signing in
  replaces it

#### Scenario: Obsolete authentication variables explained
- **WHEN** `AUTH_USERNAME` or `AUTH_PASSWORD` is set in the environment
- **THEN** the screen states that it is no longer used and that signing in to
  Plex is how Marquee is entered

#### Scenario: A bypassed install is told its login is back
- **WHEN** `AUTH_BYPASS` is set in the environment
- **THEN** the screen states that it no longer disables the login and that
  signing in to Plex is now required

### Requirement: The documented configuration surface is chosen by audience
Documentation of an environment variable SHALL follow from who is expected to set
it, not from whether the code happens to read it. Reading a variable is not by
itself a reason to publish it.

Variables an install is expected to set SHALL be listed in the README's
configuration table with their default. Variables that exist only for local
development SHALL be documented in `docs/development-workflow.md` instead, where
the toolchain they serve is described, so the user-facing table stays a list of
decisions a user actually has to make.

A variable that becomes a setting the store owns SHALL leave the README's
configuration table, because an install is no longer expected to set it. The rule
is unchanged by such a move; only which variables satisfy it changes. The test's
positive control SHALL therefore be a variable that cannot become a setting —
otherwise the control is retired by the next change that relocates one, and the
absence assertions it protects quietly lose their meaning.

The layout of the `/config` volume SHALL be presented as fixed. `DATA_DIR` and
`POSTERS_DIR` SHALL therefore remain absent from the README, even though the code
reads them: the README's promise is that backing up `/config` backs up
everything, and advertising the subpaths as movable invites installs that split
the volume and then discover the promise no longer holds for them. They remain
overridable for the operator who already knows they exist; they are not offered.

This exclusion SHALL extend to every user-facing document, not the README alone.
A variable withheld from the README because the volume layout is fixed is
withheld for a reason that a second user-facing page does not change, so
documenting it there would overturn the decision while leaving the test that
guards it passing.

This split SHALL be asserted by a test, for the same reason each default is: a
decision recorded only in prose is one a later edit reverses without anything
failing. The test SHALL assert both directions — that the variables meant to be
documented are present where they belong, and that the ones deliberately withheld
are absent — so that neither an accidental removal nor an accidental addition
passes unnoticed.

#### Scenario: A developer-only setting is kept out of the user-facing table
- **WHEN** a reader looks up `DISPLAY_ERRORS`
- **THEN** it is described in `docs/development-workflow.md`
- **AND** it does not appear in the README's configuration table

#### Scenario: The volume layout reads as fixed
- **WHEN** a reader consults the README for what `/config` contains
- **THEN** the posters, data, and session directories are described as its
  contents
- **AND** no environment variable is offered for relocating them individually

#### Scenario: A withheld variable stays withheld across every user-facing page
- **WHEN** a user-facing page other than the README documents configuration
- **THEN** `DATA_DIR` and `POSTERS_DIR` are absent from it too
- **AND** it refers the reader to `docs/development-workflow.md` rather than
  restating them

#### Scenario: An undocumented setting is still pinned by a test
- **WHEN** a variable is deliberately left out of the user-facing documentation
- **THEN** its default is still asserted by a test, so that omitting it from the
  documentation does not also omit it from the guarantees

#### Scenario: Adding a withheld variable to the README fails a test
- **WHEN** an edit names `DATA_DIR` or `POSTERS_DIR` in the README
- **THEN** a test fails, requiring the decision to be overturned deliberately
  rather than drifting

#### Scenario: Removing a documented variable from the README fails a test
- **WHEN** an edit removes a variable an install is expected to set, such as
  `SESSION_DIR`, from the README
- **THEN** a test fails, so the absence assertions cannot be satisfied by
  documentation that has gone missing entirely

#### Scenario: A relocated setting leaves the README without breaking the control
- **WHEN** a variable listed as the test's positive control becomes a setting the
  store owns
- **THEN** the control is replaced with a variable that cannot become a setting
- **AND** the relocated variable is removed from the README's configuration table

### Requirement: A tooltip is never the only place a reason is given
A tooltip SHALL NOT be the sole carrier of the reason a control is refusing, is
unavailable, or is behaving other than a user would expect. Such a reason SHALL
be available through something that does not depend on the input device — the
content the control opens to, the text beside it, or the message the action
returns.

This follows from the existing tooltip requirement rather than qualifying it.
That requirement already states that suppressing tooltips must not remove any
information a touch user needs, and discharges the obligation by requiring the
host to remain usable and to retain its accessible name. That discharge is
correct for the two kinds of content it was written for: a tooltip that repeats
text the host has truncated, and a hint about what a control does. It is not
sufficient for a third kind. **A reason is not a hint.** A hint elaborates on
what a control's own label already conveys, so a user who never sees it is
merely less informed; a reason supplies the only account of why an action did
not happen, so a user who never sees it is told nothing at all. Retaining an
accessible name does not discharge the obligation, because the name states what
the control is, not why it will not act.

Where a reason exists and the interface has no device-independent place to put
it, that is a defect in the interface rather than a case for a second,
touch-specific hint mechanism. Adding one would reintroduce the device
detection the tooltip requirement deliberately settled, and would leave the
reason stated twice, in two places that can disagree.

#### Scenario: A refusing control does not explain itself only on hover
- **WHEN** a control refuses an action, is unavailable, or behaves unexpectedly,
  and a reason for that is offered anywhere in the interface
- **THEN** that reason is reachable without a hovering pointer

#### Scenario: A touch user is given the reason
- **WHEN** a user on a touch-only device encounters a control whose reason a
  pointer user would be shown
- **THEN** they are given the same reason through a channel their device
  supports

#### Scenario: An accessible name is not a reason
- **WHEN** a control's only device-independent text is its accessible name
- **THEN** that alone does not satisfy this requirement, because a name states
  what the control is rather than why it will not act

#### Scenario: Hints are unaffected
- **WHEN** a tooltip carries a hint or repeats text its host has visually
  truncated, rather than the reason a control is refusing
- **THEN** it remains a tooltip and requires no device-independent duplicate

### Requirement: A surface is named one way wherever it is named
The application SHALL distinguish a **named surface** from a description of one,
and SHALL spell each in its own register.

A named surface is a destination or overlay the interface offers by name — Poster
Wall, Import from Plex, Plex Connection, Plex Posters, Find Posters, Support
Development. Such a name SHALL be Title Case, and SHALL be the same string in
every placement that names it: the navigation entry, the tray or dialog title, the
page heading, the document title, and the accessible name.

Everything else a user reads SHALL be sentence case. This covers actions ("Change
poster", "Send to Plex", "Copy URL", "Full screen", "Save settings", "Clear
search"), confirmation titles ("Delete poster?", "Send to Plex?"), form labels,
section headings ("Presentation", "Auto-import", "Updates"), and positional
accessible names ("First page", "More actions", "Poster actions", "Sort order").

The two registers SHALL be allowed to describe the same destination differently,
and that is not a divergence. "Orphans" names the destination in navigation;
"Orphaned posters" describes what the page holds, and appears identically in the
page heading, the document title and the tray that opens it. A name and a
description of the same thing are two correct strings in two registers; the same
name spelled two ways is one incorrect string.

A name appearing inside a sentence SHALL keep its Title Case. This requirement
governs how a surface is named, not how prose is written.

Two placements of a name SHALL NOT be independent literals where the application
can avoid it. Every label a user meets at both widths is emitted once and drawn
twice — the navigation entries from one macro that both the desktop header and the
phone tray call, the sort buttons from one macro that the desktop toolbar and the
phone tray call, the card actions from one macro whose markup the touch action
sheet clones rather than re-renders. A mobile/desktop divergence in those is not
merely absent but unrepresentable, and that SHALL remain the primary defence.

Where a name genuinely cannot come from one place — a surface declared in one
template and named by an entry in another — the agreement between them SHALL be
asserted by a test that compares the two rendered strings to each other rather
than to a hard-coded expectation, so that editing either side alone fails. Such a
test cannot catch a new surface whose name was never in the right register to
begin with; that is why the rule is stated here in prose as well.

The short form a navigation entry renders in a narrow header SHALL NOT be treated
as a second name. It is hidden from assistive technology and the entry's
accessible name always carries the full name, so the label shortens and the name
does not.

#### Scenario: A named surface is spelled identically in every placement

- **WHEN** a surface is offered by name — in navigation, as a tray or dialog
  title, as a page heading, as the document title, or as an accessible name
- **THEN** every one of those placements uses the same Title Case string
- **AND** no placement introduces a variant spelling of it

#### Scenario: An action is sentence case

- **WHEN** a control names something the user does rather than a place they go
- **THEN** its label is sentence case, capitalising only the first word and any
  proper noun it contains

#### Scenario: A name and a description of the same destination both stand

- **WHEN** navigation names a destination "Orphans" and the page it opens is
  headed "Orphaned posters"
- **THEN** both are correct, because one names the destination and the other
  describes its contents
- **AND** each is used consistently wherever it applies

#### Scenario: A name inside a sentence keeps its casing

- **WHEN** prose refers to a named surface, as the connection screen does in
  saying the Poster Wall is unaffected
- **THEN** the name keeps its Title Case within the sentence
- **AND** this requirement does not otherwise govern the casing of that sentence

#### Scenario: A shortened navigation label is not a second name

- **WHEN** the desktop header renders a navigation entry's short form because the
  bar is too narrow for the full label
- **THEN** the short form is hidden from assistive technology
- **AND** the entry's accessible name is still the surface's full name

#### Scenario: An entry and the surface it opens are compared to each other

- **WHEN** a navigation entry names a surface that is declared in a different
  template from the entry itself
- **THEN** a test reads both rendered strings and asserts they are equal
- **AND** editing either the entry's label or the surface's name alone fails that
  test

### Requirement: Header brand mark is set off from the page
The header brand mark's square is the page's own colour, so the header SHALL draw a
thin light ring and a soft shadow around it, the border the project family's logos
share. The ring SHALL follow the mark's rounded square exactly, its corner radius
being the same fraction of the mark's width as the square's own corner, so no gap or
overlap shows at the corners.

#### Scenario: Ring and shadow surround the header mark
- **WHEN** a page rendered from the shared layout is shown
- **THEN** the header brand mark is surrounded by a 1px light ring
- **AND** it casts a soft shadow below it

#### Scenario: Ring corners follow the mark's own corners
- **WHEN** the corner radius of the header mark's rounded square is compared with
  the corner radius of its ring
- **THEN** both are the same fraction of the mark's width

#### Scenario: Changing the mark's corner without the ring is detectable
- **WHEN** the corner radius of the square in `public/assets/logo.svg` is changed
  without the ring's corner radius being changed to match
- **THEN** the application-shell test suite fails, rather than the ring silently
  pulling away from the mark's corners
