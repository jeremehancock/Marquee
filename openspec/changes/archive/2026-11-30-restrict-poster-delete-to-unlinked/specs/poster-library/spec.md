## MODIFIED Requirements

### Requirement: Delete a poster
The system SHALL allow an authenticated user to delete a poster from a category
only when that poster is unlinked: no Plex item mapping records it. Deleting an
unlinked poster SHALL remove its image file, and the gallery SHALL offer Delete
on an unlinked poster and on no other.

A linked poster SHALL NOT be deletable from the gallery, because deleting it
does not last. The next import, manual or scheduled, finds the Plex item with no
record of it, treats it as new, and downloads its poster again, so a
confirmation promising a permanent delete would be false. An unlinked poster is
the opposite case: no import can bring it back, and the Orphans screen, which
works from mappings, can never list it, so the gallery is the only place it can
be removed. A poster whose Plex item no longer exists is still linked by this
definition and is removed from the Orphans screen, which confirms with Plex that
the item is gone before deleting.

Whether a poster is linked SHALL be decided by whether a mapping records it, not
by whether Plex is currently configured or reachable. Plex being unavailable
does not make a linked poster's delete last any longer.

The system SHALL enforce this when the delete is requested, not only by not
offering the control. A request to delete a linked poster SHALL leave the file
and every mapping untouched and SHALL report that the poster is linked to Plex
and would return on the next import, which is distinct from the report for a
poster that does not exist.

#### Scenario: Poster is deleted
- **WHEN** an authenticated user deletes a poster that no Plex item mapping
  records
- **THEN** the system removes the image file and it no longer appears in the
  gallery

#### Scenario: Mapping is cleared with the file
- **WHEN** an authenticated user deletes a poster
- **THEN** no Plex item mapping records that poster afterwards, because a poster
  that has one is refused rather than deleted
- **AND** no orphan entry can later be produced from the deleted poster

#### Scenario: Delete is offered only on unlinked posters
- **WHEN** the gallery renders a poster that a Plex item mapping records, and
  another that none records
- **THEN** Delete is offered for the unrecorded poster only, in both the hover
  overlay and the touch action sheet

#### Scenario: A linked poster's delete request is refused
- **WHEN** a request to delete a poster that a Plex item mapping records reaches
  the system, whether or not the gallery offered the control
- **THEN** the image file and every mapping for it are left in place
- **AND** the user is told the poster is linked to Plex and would come back on
  the next import

#### Scenario: Unavailable Plex does not unlock delete
- **WHEN** the gallery renders a poster that a Plex item mapping records while
  Plex is not configured or cannot be reached
- **THEN** Delete is not offered for it, and a request to delete it is refused

#### Scenario: A poster linked after the page loaded is refused
- **WHEN** a user confirms Delete on a poster that was unlinked when the gallery
  rendered, but an import has since recorded a mapping for it
- **THEN** the delete is refused with the linked-poster explanation, and the
  poster remains

#### Scenario: An orphan is not deleted from the gallery
- **WHEN** a poster's mapping records a Plex item that no longer exists
- **THEN** the gallery does not offer Delete for it, and it can be removed from
  the Orphans screen

### Requirement: Poster actions on touch devices
On touch devices the poster actions SHALL be presented in a bottom action sheet
opened by tapping the poster, rather than overlaid on the poster itself, so every
action is shown at full size and none can be triggered by accident. The sheet's
heading SHALL name the poster using exactly the same title as its caption —
as recorded by Plex, release year in parentheses. The heading SHALL NOT append the
source library, because the user reached the sheet by tapping that poster in a
view they chose, and a parenthesised library beside a parenthesised year reads as
two competing parentheticals.

#### Scenario: Tapping a poster opens the action sheet
- **WHEN** a user taps a poster on a touch device
- **THEN** a sheet opens listing that poster's actions (change, send/fetch to
  Plex when linked, download, related posters, full screen, delete when
  unlinked) with its title

#### Scenario: Sheet heading matches the caption
- **WHEN** the action sheet opens for a Plex-imported poster whose caption shows
  "Louis and the Nazis (2003)"
- **THEN** its heading shows "Louis and the Nazis (2003)" — the same text, with no
  library appended

#### Scenario: No tap-through
- **WHEN** a user taps a poster on a touch device
- **THEN** the tap opens the sheet only and does not trigger any poster action

#### Scenario: Dismissing the sheet
- **WHEN** the user taps outside the sheet, presses Escape, or runs one of its
  actions
- **THEN** the sheet closes

### Requirement: Poster presentation
The gallery SHALL show each poster's title in a caption beneath the poster, size
posters large enough for the overlay action stack to fit, and lazy-load images
with a subtle placeholder animation that resolves when the image loads. The
placeholder animation and fade-in SHALL apply on every page that renders poster
cards, not only the gallery, and SHALL resolve whether the image loads or fails.
For a poster mapped to a Plex item, the caption and its tooltip SHALL show the
title recorded for that item at import, **not** a title reconstructed from the
poster's filename. The filename is a sanitised, lossy copy: import flattens every
run of non-alphanumeric characters and appends the source library, so a title
rebuilt from it loses punctuation and gains a library token that the recorded
title never had. A poster with no such record, or whose recorded title is empty,
SHALL fall back to the filename-derived title.

When the poster's media has a known release year, the caption and its tooltip
SHALL append that year in parentheses (e.g. "Louis and the Nazis (2003)"), so the
year reads as metadata rather than as part of the title. The year SHALL NOT be
appended when the title already contains it in parentheses, so a Plex title that
names its own year (e.g. a show "Lucky (2026)") shows that year once rather than
twice. A poster with no known year SHALL be shown unchanged.

**TV season posters SHALL never be given a year.** A season record carries its
*show's* release year, because Plex reports no year on a season node, so appending
it would date every season of a long-running show to the year that show began.
A year that is part of the show's own title (e.g. "Lucky (2026) - Season 1") SHALL
still be shown, because it belongs to the title Plex reported rather than being
added by the system.

The check for an already-present year SHALL match the parenthesised form
specifically, never bare digits, so a title whose own words include a number (e.g.
"Class of 2026", "Blade Runner 2049", the series "1883") keeps those digits and
still receives its release year.

Every place the gallery names a poster SHALL use this one title — the caption, its
tooltip, the image's alternative text, the action sheet heading, the change-poster
dialog heading, and the delete confirmation — so a poster reads identically
wherever it appears.

Rendering the caption SHALL NOT modify any stored state: no poster file is
renamed and no database row is written.

The caption SHALL be constrained to a single line no wider than the poster above
it, truncating with an ellipsis rather than wrapping, so a long title never pushes
the following row of posters down.

#### Scenario: Title beneath the poster
- **WHEN** the gallery renders a poster
- **THEN** its title appears in a caption below the image rather than inside the
  hover overlay

#### Scenario: Caption omits the library token
- **WHEN** the gallery renders a Plex-imported poster whose filename carries its
  library (e.g. `Louis_and_the_Nazis_2003_Movies.jpg` from the "Movies" library)
- **THEN** the caption shows the recorded title, "Louis and the Nazis (2003)",
  with no library token — the recorded title never held one

#### Scenario: Caption preserves punctuation the filename lost
- **WHEN** the gallery renders a poster whose recorded title contains characters
  the filename sanitiser replaces — e.g. "Marvel's Agents of S.H.I.E.L.D." or
  "Spider-Noir B&W"
- **THEN** the caption shows those characters, rather than the underscores-turned-
  spaces of the filename ("Marvel s Agents of S H I E L D")

#### Scenario: A known year is appended
- **WHEN** the gallery renders a movie or TV show poster whose recorded title does
  not name its year — e.g. a movie "Louis and the Nazis" (2003) or a show
  "Breaking Bad" (2008)
- **THEN** the caption appends it: "Louis and the Nazis (2003)", "Breaking Bad
  (2008)"

#### Scenario: A season shows no year
- **WHEN** the gallery renders a season poster — e.g. "Breaking Bad - Season 5",
  whose record carries the show's year of 2008
- **THEN** the caption shows "Breaking Bad - Season 5" with no year appended,
  rather than dating a 2012 season to 2008

#### Scenario: A season keeps a year belonging to its show's title
- **WHEN** the gallery renders a season of a show Plex names "Lucky (2026)", whose
  recorded title is "Lucky (2026) - Season 1"
- **THEN** the caption shows "Lucky (2026) - Season 1" — the year is part of the
  reported title, so it is neither removed nor duplicated

#### Scenario: A year already in the title is not repeated
- **WHEN** the gallery renders a poster whose recorded title already contains its
  year in parentheses — e.g. a show Plex names "Lucky (2026)" with a stored year
  of 2026
- **THEN** the caption shows "Lucky (2026)", naming the year once

#### Scenario: Numbers in the title are not mistaken for a present year
- **WHEN** the gallery renders a poster whose recorded title contains bare digits
  matching its year — e.g. a movie "Class of 2026" released in 2026
- **THEN** the caption still appends the year, "Class of 2026 (2026)", because the
  digits are not parenthesised

#### Scenario: Numbers in the title survive
- **WHEN** the gallery renders a poster whose title contains digits that are not
  its year — e.g. the series "1883" (2021) or the movie "Blade Runner 2049" (2017)
- **THEN** those digits remain and the release year is appended: "1883 (2021)",
  "Blade Runner 2049 (2017)"

#### Scenario: Poster with no known year
- **WHEN** the gallery renders a poster that has no stored year (e.g. a
  collection, or a poster with no Plex mapping)
- **THEN** the caption shows its title with no parenthesised year added

#### Scenario: Captions never rewrite stored state
- **WHEN** the gallery renders any caption, including one whose year was appended
- **THEN** the poster's filename on disk and its database row are unchanged

#### Scenario: Tooltip also omits the library token
- **WHEN** a user hovers a poster
- **THEN** the tooltip shows exactly the same title as the caption, library token
  included nowhere

#### Scenario: The delete confirmation names the poster the same way
- **WHEN** a user deletes an unlinked poster, whose caption shows its
  filename-derived title
- **THEN** the confirmation names that poster exactly as its caption does

#### Scenario: Non-Plex poster keeps its full title
- **WHEN** the gallery renders a poster with no `plex_items` record, or one whose
  recorded title is empty
- **THEN** the caption shows the filename-derived title, unchanged from the
  behaviour before this change

#### Scenario: Long caption truncates instead of wrapping
- **WHEN** a poster's caption is longer than the poster is wide
- **THEN** the caption stays on a single line no wider than the poster and ends
  in an ellipsis, and the posters below it are not pushed down

#### Scenario: Lazy-load animation
- **WHEN** a poster image has not yet loaded
- **THEN** a subtle placeholder animation is shown and the image fades in once
  loaded

#### Scenario: Poster cards outside the gallery
- **WHEN** a page other than the gallery renders poster cards, such as the
  orphans page
- **THEN** each poster image fades in once loaded, rather than staying invisible
  behind a placeholder that animates indefinitely

#### Scenario: Image that fails to load
- **WHEN** a poster image request fails
- **THEN** the placeholder animation stops rather than continuing to suggest the
  image is still loading

### Requirement: Poster cards fit their full action stack
A poster card SHALL be tall enough to show its complete action stack without
clipping or scrolling, at every viewport width at which the gallery is shown on a
pointer device. Because a card's height is a fixed ratio of the grid's column
width, the grid's minimum column width SHALL be large enough that the tallest
possible stack (the six actions shown for a poster linked to Plex) fits within
the resulting card. The minimum column width was set when that stack held seven
actions, Delete among them, and it is kept: a linked poster no longer offers
Delete, so its stack now fits with room to spare, and narrowing the grid to
match is a separate decision.

This makes precise the sizing already required by "Poster presentation", which
states that posters are sized large enough for the overlay action stack to fit.
Before this requirement that held at most column widths but not the narrowest,
where a linked poster's stack was clipped and the overlay scrolled.

#### Scenario: A linked poster's full stack fits at the narrowest column
- **WHEN** the gallery is viewed on a pointer device at the viewport width that
  produces the narrowest grid columns
- **AND** a poster linked to Plex is hovered, showing all six actions
- **THEN** every action is visible within the card without the overlay scrolling

#### Scenario: An unlinked poster is unaffected
- **WHEN** a poster with no Plex link is hovered at any viewport width
- **THEN** its five actions are shown in full, as before

#### Scenario: Column count at the full content width is unchanged
- **WHEN** the gallery is viewed at or above the content column's maximum width
- **THEN** the grid shows the same number of columns as it did before this
  requirement

### Requirement: Related posters action
Every poster SHALL offer an action that finds the other posters belonging to the
same work — a show together with its seasons, a film together with its sequels
and its collection — without the user having to read the title off the card and
type it into the search box.

The action SHALL be labelled **Related posters** and SHALL be offered for every
poster in every category, on pointer devices and touch devices alike. It SHALL
NOT be switched off, hidden, or conditioned on the poster having a Plex record: a
poster with no record searches its own filename-derived title, which is narrow
but never wrong.

Activating it SHALL present, in the All view, the **set** the poster belongs to.

A poster's set SHALL be identified by the Plex item it belongs to, recorded at
import, and SHALL be resolved by that identity rather than by matching titles:

| Poster | Its set |
| --- | --- |
| A TV show | itself |
| A TV season | its show |
| A collection | itself |
| A movie in a collection | every collection holding it |

A poster SHALL be shown in a set whenever that set is among the ones it records,
so a poster belonging to several appears in each of them. Activating the action on
**any** member SHALL open a set holding every other member — a late season and its show, a
sequel and the film it followed, alike. A set SHALL therefore not depend on which
member it was opened from.

Because a set is identified rather than described, two works that share a title
SHALL NOT be gathered into one set, and members that share no words in their
titles — as the films of a studio or franchise collection often do not — SHALL
still be gathered.

A poster's own set SHALL include itself, so the poster the action was activated on
is always among the results.

A poster with **no recorded set** — a movie in no collection, a poster with no
Plex record, or any poster whose set has not been recorded yet — SHALL fall back to
searching for the poster's **related title**, which SHALL be:

- for a TV season, the title recorded for its **show**, so the search gathers the
  show's poster and every sibling season rather than the one season it started
  from;
- for a movie, TV show, or collection, the title recorded for that item;
- for a season whose show title has not yet been recorded, the recorded display
  title with its own season removed — that title being the show's and the
  season's joined, and the season number being recorded already, so the suffix
  removed is one the system can name rather than one it goes looking for;
- for a poster with no Plex record at all, the poster's own filename-derived
  title.

The removal SHALL be narrow. It SHALL remove only a trailing season matching the
season number recorded for that poster, and SHALL leave any title it does not
recognise exactly as it is. It SHALL NOT split the title at its last or first
separator: a show whose own name contains one, and a season whose name does, are
both real, and either split would produce a plausible-looking wrong answer. A
title the removal does not recognise is narrow rather than incorrect, and the
recorded show title supersedes it at the next import.

The removal SHALL NOT produce an empty query, which would match every poster.

The related title SHALL be the recorded title alone and SHALL NOT carry the
release year the caption appends. A year in the query would narrow the search back
to the single poster the action was started from, which is the opposite of its
purpose.

The action SHALL be rendered as a link to the filtered view it produces, so it
works when scripting is unavailable and can be opened in a new tab or copied like
any other link. Where scripting is available the gallery SHALL intercept it and
change view without a full page reload, through the same single routine that a
category tab tap uses, so the active tab, the results, the browser title, the
history entry, the carried query, the scroll position, and infinite scroll are all
left correct.

The action SHALL be rendered from the same markup on both surfaces, so the label
and icon a user learns on one cannot differ from the other.

The results SHALL be presented from the top, whatever the reader's scroll
position when the action was activated. A new view is a new list and is read from
its first result.

This SHALL hold when the action is activated from the touch action sheet, where
the page behind the sheet is pinned and cannot be scrolled: the position the page
is released to when the sheet closes SHALL be the top of the new view, not the
offset the reader held in the view they left.

The action SHALL NOT add a control to the stack beyond the one it replaced. It
takes the place of Copy URL, leaving six controls for a poster linked to Plex
(which does not offer Delete) and five otherwise, so the sizing fixed by "Poster
cards fit their full action stack" is unchanged.

#### Scenario: Related posters from a TV season
- **WHEN** a user activates Related posters on the poster for "Breaking Bad -
  Season 5", whose set has been recorded
- **THEN** the gallery shows the All view holding that show's set
- **AND** the show's own poster and every imported season of it are among the
  results

#### Scenario: Related posters from a film in a collection
- **WHEN** a user activates Related posters on a film recorded as belonging to a
  collection
- **THEN** the gallery shows the All view holding that collection's set
- **AND** every other imported film in that collection is among the results
- **AND** the collection's own poster is among them when it has been imported

#### Scenario: The same set from any member
- **WHEN** a user activates Related posters on the last film of a collection, and
  separately on the first
- **THEN** both show the same set

#### Scenario: Overlapping collections each gather their shared films
- **WHEN** a film belongs to two collections and a user opens either of them
- **THEN** that film is among the results both times
- **AND** neither collection is reduced to its own poster by the other having
  claimed the film

#### Scenario: A set whose members share no words
- **WHEN** a user activates Related posters on a film in a collection whose films
  have no words in common, such as a studio or franchise collection
- **THEN** every film in that collection is shown
- **AND** the result does not depend on the films resembling one another by name

#### Scenario: Two works sharing a title are not merged
- **WHEN** two shows have the same title and a user activates Related posters on a
  season of one of them
- **THEN** only that show and its own seasons are shown

#### Scenario: A collection's poster need not have been imported
- **WHEN** a user activates Related posters on a film whose collection's own
  poster has not been imported
- **THEN** the other films of that collection are still shown
- **AND** no error is reported

#### Scenario: A film in no collection falls back to a title search
- **WHEN** a user activates Related posters on a film that belongs to no
  collection
- **THEN** the gallery shows the All view filtered by that film's title
- **AND** the films sharing that title are among the results, as they were before
  sets were recorded

#### Scenario: The release year is not part of the query
- **WHEN** a user activates Related posters on a poster captioned "The Matrix
  (1999)"
- **THEN** the query is "The Matrix"
- **AND** posters for the other films of that name are among the results

#### Scenario: Offered for every poster
- **WHEN** a poster's actions are shown, whatever its category and whether or not
  it is linked to a Plex item
- **THEN** Related posters is present and can be activated

#### Scenario: A poster with no Plex record searches its own title
- **WHEN** a user activates Related posters on a poster that has no Plex mapping
- **THEN** the gallery shows the All view filtered by the poster's
  filename-derived title
- **AND** no error is reported

#### Scenario: A season whose show title is not yet recorded
- **WHEN** a user activates Related posters on a season titled "Severance -
  Season 1" that was imported before show titles were recorded, and whose
  recorded season number is 1
- **THEN** the gallery shows the All view filtered by "Severance"
- **AND** the show's poster and every sibling season are among the results,
  without the user having run an import first

#### Scenario: A season whose name the removal does not recognise
- **WHEN** a user activates Related posters on a season whose recorded title does
  not end in the season its recorded season number predicts
- **THEN** the query is that season's title unchanged
- **AND** the result is narrow rather than incorrect, and widens once the show
  title has been recorded by a later import

#### Scenario: A show whose own name contains the separator is not split
- **WHEN** a season of a show named "Cowboy Bebop - Remastered" is activated and
  no show title has been recorded for it
- **THEN** the query is "Cowboy Bebop - Remastered", not "Cowboy Bebop"

#### Scenario: The action works without scripting
- **WHEN** scripting is unavailable and a user follows the Related posters action
- **THEN** the browser loads the All view filtered by the related title

#### Scenario: The stack does not grow
- **WHEN** a poster linked to Plex is hovered on a pointer device
- **THEN** six action controls are shown, Related posters among them
- **AND** the grid's column width is unchanged from before this action existed

#### Scenario: Both surfaces show the same control
- **WHEN** the Related posters control in the pointer-device overlay and the one
  in the touch action sheet are compared
- **THEN** they carry the same label and the same icon

#### Scenario: Activating it from the touch sheet closes the sheet
- **WHEN** a user activates Related posters from the touch action sheet
- **THEN** the sheet closes and the filtered All view is shown

#### Scenario: The results are read from the top
- **WHEN** a user scrolls part-way down a category and activates Related posters
  on a poster there
- **THEN** the All view is shown scrolled to its first result

#### Scenario: A sheet dismissal does not restore the previous view's position
- **WHEN** a user scrolls part-way down a category on a touch device, taps a
  poster to open its action sheet, and activates Related posters
- **THEN** the page is released at the top of the All view
- **AND** it is not returned to the offset it held in the category the user left
