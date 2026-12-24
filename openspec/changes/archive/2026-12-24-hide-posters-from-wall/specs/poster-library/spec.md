# Spec Delta

## ADDED Requirements

### Requirement: Hide from wall action
A Movie or TV Show poster linked to a Plex item SHALL offer **Hide from wall**, or
**Show on wall** when its title is hidden. It SHALL be offered whether or not Plex
can be reached, and SHALL act without a confirmation because it is reversible. A
TV Season poster, and a poster with no Plex mapping, SHALL NOT offer it.

#### Scenario: Hiding from the gallery
- **WHEN** a user activates Hide from wall on a movie's poster
- **THEN** the title is hidden from the wall, a short confirmation is shown, and
  the action reads Show on wall

#### Scenario: Showing again from the gallery
- **WHEN** a user activates Show on wall
- **THEN** the title can appear on the wall again and the action reads Hide from
  wall

#### Scenario: Not offered where it means nothing
- **WHEN** the gallery renders a TV Season poster or an unlinked poster
- **THEN** neither offers the action, and a request naming one is refused

#### Scenario: Plex is unavailable
- **WHEN** Plex cannot be reached
- **THEN** the action is still offered on a linked movie or show, and works

### Requirement: Hide a collection's movies from the wall
A Collection poster SHALL offer **Hide all from wall** when Marquee has recorded
movies in that collection, and **Show all on wall** when every one of them is
hidden. It SHALL hide or show each movie individually. It SHALL NOT affect movies
that join the collection later.

#### Scenario: Hiding a collection's movies
- **WHEN** a user activates Hide all from wall on a collection's poster
- **THEN** every movie recorded in that collection is hidden, and the message says
  how many the collection has

#### Scenario: One movie put back
- **WHEN** a collection's movies are hidden and the user activates Show on wall on
  one of them
- **THEN** only that movie returns to the wall
- **AND** the collection offers Hide all from wall the next time it is rendered

#### Scenario: A movie joins later
- **WHEN** a movie is added to the collection after its movies were hidden
- **THEN** that movie is not hidden

#### Scenario: No recorded movies
- **WHEN** a collection has no movies recorded, such as one in a TV library
- **THEN** its poster does not offer the action

### Requirement: Changing wall visibility keeps the user's place
Hiding or showing SHALL update the action on the poster acted on without redrawing
the grid, moving the page, or taking keyboard focus away from the control. The
request SHALL state the wanted result rather than reverse the current one.

#### Scenario: Deep in a scrolled list
- **WHEN** a user on a phone has scrolled through several batches and hides a
  poster
- **THEN** the same posters stay loaded and the page does not move

#### Scenario: Keyboard focus
- **WHEN** a keyboard user activates the action on a pointer device
- **THEN** focus stays on it and its new label is available to assistive technology

#### Scenario: Out-of-date page
- **WHEN** a page still offers Hide from wall for a title already hidden elsewhere,
  and the user activates it
- **THEN** the title stays hidden

#### Scenario: Change fails
- **WHEN** the change could not be stored
- **THEN** the action's label does not change and the user is told

## MODIFIED Requirements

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
  Plex when linked, download, related posters, full screen, hide from or show on
  the wall when offered, delete when unlinked) with its title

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

### Requirement: Poster action controls carry icons
Every control in a poster's action set — Change poster, Send to Plex, Fetch from
Plex, Download, Related posters, Full screen, Hide from wall and Show on wall
(with their collection forms), and Delete — SHALL present an icon
beside its label, so an action can be found by shape without reading the stack.
The icon SHALL lead the control and the controls SHALL be aligned so their icons
form a single column, since a glyph at a different horizontal position on every
row cannot be scanned.

Labels SHALL be retained on every control, at every viewport width, in both the
pointer-device overlay and the touch action sheet. The icon is an aid to
recognition and SHALL NOT be the only thing identifying a control: each icon SHALL
be hidden from assistive technology, and the control's accessible name SHALL
continue to come from its label.

The icon SHALL NOT increase a control's height. It sits beside the label rather
than above it, so the action stack occupies no more of the card than it does
without icons.

The two Plex actions SHALL be distinguished by direction and by nothing else.
Fetch from Plex SHALL use the same glyph as Import from Plex, because it performs
the same operation on a single item rather than a library. Send to Plex SHALL use
that glyph with its arrow reversed, keeping every other part of the mark
identical, so direction carries the whole distinction between two actions that
move the same image opposite ways and are each irreversible.

Related posters SHALL carry a glyph of its own, distinct from the glyph used for
the Collections category, because the action gathers posters that share a title
and a Plex collection is a different thing that happens to be adjacent in meaning.

Hiding from and showing on the wall SHALL carry different glyphs, so the state can
be told apart by shape. Neither SHALL reuse the Full screen glyph.

The action sheet shown on touch devices SHALL present the same icons as the
pointer-device overlay, since it renders the poster's own action controls.

#### Scenario: Each action control shows an icon beside its label
- **WHEN** a poster's actions are shown on a pointer device
- **THEN** each control displays an icon followed by its text label
- **AND** no label has been removed or shortened to make room

#### Scenario: Icons line up in a column
- **WHEN** the action controls are shown
- **THEN** their icons share a single horizontal position, so the set reads as a
  column rather than as centred rows

#### Scenario: Fetch from Plex matches Import from Plex
- **WHEN** the Fetch from Plex control and the Import from Plex navigation action
  are compared
- **THEN** they display the same glyph

#### Scenario: Send to Plex reverses that glyph
- **WHEN** the Send to Plex and Fetch from Plex controls are compared
- **THEN** their glyphs are identical apart from the direction of the arrow

#### Scenario: Related posters does not reuse the Collections glyph
- **WHEN** the Related posters control and the Collections category are compared
- **THEN** they display different glyphs

#### Scenario: Hide and show have different glyphs
- **WHEN** the action on a hidden title and on one that is not hidden are compared
- **THEN** they display different glyphs

#### Scenario: The touch action sheet shows the same icons
- **WHEN** a user taps a poster on a touch device and the action sheet opens
- **THEN** each action in the sheet displays the same icon it has in the
  pointer-device overlay

#### Scenario: Icons do not name the controls
- **WHEN** a poster's action controls are read by assistive technology
- **THEN** each control is announced by its label, and its icon is not announced

#### Scenario: Icons do not make the stack taller
- **WHEN** a poster's action stack is rendered with icons
- **THEN** each control occupies the same height it did without one

### Requirement: Poster cards fit their full action stack
A poster card SHALL be tall enough to show its complete action stack without
clipping or scrolling, at every viewport width at which the gallery is shown on a
pointer device. Because a card's height is a fixed ratio of the grid's column
width, the grid's minimum column width SHALL be large enough that the tallest
possible stack (the seven actions shown for a movie, TV show or collection linked
to Plex, wall visibility among them) fits within the resulting card. The minimum
column width was set for a stack of seven and is unchanged.

This makes precise the sizing already required by "Poster presentation", which
states that posters are sized large enough for the overlay action stack to fit.
Before this requirement that held at most column widths but not the narrowest,
where a linked poster's stack was clipped and the overlay scrolled.

#### Scenario: A linked poster's full stack fits at the narrowest column
- **WHEN** the gallery is viewed on a pointer device at the viewport width that
  produces the narrowest grid columns
- **AND** a poster linked to Plex is hovered, showing all seven actions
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
takes the place of Copy URL, so it leaves the number of controls as it was, and the sizing fixed by "Poster
cards fit their full action stack" is unaffected by it.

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
- **THEN** Related posters is one control among those shown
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

### Requirement: The gallery reads a category's recorded facts once per render
Rendering a view SHALL read each category's recorded Plex facts — the item's
title, release year, season number, related title, sets, and Plex "added at"
timestamp — in **one** read per category, whatever sort order is in force and
whether or not a query or a set is active.

The number of these reads SHALL be decided by how many categories the view
holds, and SHALL NOT grow with how many facts are shown, how many filters are
applied, how the listing is ordered, or how many surfaces consume them. Adding a
fact to a poster card SHALL cost no read at all.

The Collections view SHALL count as holding Movies as well for this purpose,
because whether a collection offers to hide or show its movies depends on them. It
therefore reads two categories.

This governs the reads that **scan** a category. Naming a set is a separate
question answered by a single lookup keyed on the set, once per render rather
than once per category, and is not one of these reads.

Every fallback that a fact's absence produces SHALL be preserved exactly:

- a poster whose recorded title is empty SHALL be captioned from its filename;
- a poster with no recorded year SHALL be captioned without one;
- a poster with no recorded set SHALL fall back to the title search;
- a poster with no recorded "added at" timestamp SHALL be ordered by its file's
  modification time.

Whether a poster offers the actions that need a live Plex connection SHALL
continue to depend on the connection as well as the mapping. The mapping outlives
a disconnection; the actions it enables do not.

#### Scenario: The aggregate view reads once per category
- **WHEN** the All view, holding four categories, is rendered and compared with a
  single-category view
- **THEN** the All view scans the recorded facts exactly three times more than
  the single-category view does

#### Scenario: Filtering adds no reads
- **WHEN** the All view is rendered with a query active
- **THEN** it scans the recorded facts no more than the unfiltered view does

#### Scenario: Showing a set adds no scans
- **WHEN** the All view is rendered showing a set
- **THEN** it scans the recorded facts no more than the unfiltered view does
- **AND** any further read it makes is the single keyed lookup that names the set

#### Scenario: Sorting by date adds no reads
- **WHEN** a view is rendered ordered by date added
- **THEN** it scans the recorded facts no more than the same view ordered by
  title

#### Scenario: A missing fact still falls back
- **WHEN** a poster's Plex record holds no title, no year, no set, and no "added
  at" timestamp
- **THEN** it is captioned from its filename without a year, its Related posters
  action searches its title, and it is ordered by its file's modification time

#### Scenario: A recorded fact is preferred to the fallback
- **WHEN** the same poster's Plex record holds a title, a year, a set, and an
  "added at" timestamp
- **THEN** each is used in place of the fallback it replaces

#### Scenario: The Collections view also reads Movies
- **WHEN** the Collections view is rendered
- **THEN** it scans the recorded facts once for Collections and once for Movies,
  however many collections it shows

#### Scenario: Wall visibility adds no scans to other views
- **WHEN** the All, Movies, TV Shows or TV Seasons view is rendered while titles
  are hidden from the wall
- **THEN** it scans the recorded facts no more than it does when none are hidden
