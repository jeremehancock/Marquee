# Poster Wall Specification

## Purpose

A full-screen, slideshow-style view of the library — posters drawn at random
from its works, cross-fading indefinitely — that becomes a live now-playing
board while Plex is streaming. Intended for a spare display or a TV, which is why
it opens in its own tab and is reachable without signing in, so an unattended
device needs no login and no authentication-bypass.

## Requirements

### Requirement: Full-screen rotating wall
The system SHALL provide a full-screen page that continuously displays posters
drawn at random from the library's works, transitioning between them
automatically. The wall SHALL open in a separate browser tab so the gallery stays
open behind it. The wall is intended for unattended display on a monitor, so it
SHALL present the posters without on-screen navigational chrome such as an exit
control; a viewer leaves by closing the tab.

#### Scenario: Wall displays posters
- **WHEN** a visitor opens the wall and the library has posters for works
- **THEN** the system presents a full-screen display that rotates through random
  posters

#### Scenario: Open the wall
- **WHEN** a user opens the Poster Wall from the gallery
- **THEN** it opens in a new tab

#### Scenario: No on-screen exit control
- **WHEN** the wall is displayed
- **THEN** it shows no exit or navigation control overlaid on the posters

#### Scenario: Empty library
- **WHEN** the library has no posters
- **THEN** the wall shows a message that there is nothing to display yet

#### Scenario: Everything is hidden
- **WHEN** the library has movie and TV show posters but every one is hidden from
  the wall
- **THEN** the wall shows the same message, which does not claim that nothing has
  been imported

### Requirement: Random poster batches
The system SHALL expose an endpoint that returns a fresh batch of random poster
references so the wall can keep refreshing without a full reload.

#### Scenario: Batch of random posters
- **WHEN** the wall requests more posters
- **THEN** the system returns a batch of poster references selected at random
  from the library's works

### Requirement: Now Playing takeover

The wall SHALL detect active Plex playback and, while one or more qualifying
sessions are streaming, take over the display: it SHALL stop showing random
posters and instead show the poster(s) of what is being watched. When every
qualifying session has stopped, the wall SHALL revert to the random rotating
wall. Detection SHALL degrade gracefully: if Plex is not configured or cannot
be reached, the wall SHALL continue showing random posters and SHALL NOT
present an error.

A session playing a title that is hidden from the wall SHALL NOT qualify. For an
episode, the title is its show. Live TV is not a library title and cannot be
hidden.

#### Scenario: A stream starts
- **WHEN** the wall is showing random posters and a qualifying Plex playback
  session becomes active
- **THEN** the wall switches to showing the poster of what is being watched

#### Scenario: All streams stop
- **WHEN** the wall is in now-playing mode and the last qualifying session ends
- **THEN** the wall reverts to showing random posters

#### Scenario: Paused playback still counts
- **WHEN** a qualifying session is paused rather than stopped
- **THEN** the wall keeps showing that stream's poster

#### Scenario: Plex unavailable
- **WHEN** Plex is not configured or cannot be reached
- **THEN** the wall continues showing random posters with no error shown

#### Scenario: Only a hidden title is streaming
- **WHEN** the only active session is playing a title hidden from the wall
- **THEN** the wall continues showing random posters

#### Scenario: A hidden title streams beside another
- **WHEN** one session plays a hidden title and another plays a title that is not
  hidden
- **THEN** the wall shows a now-playing poster for the second only

#### Scenario: An episode of a hidden show
- **WHEN** a session plays an episode of a show hidden from the wall
- **THEN** no now-playing poster is shown for it

### Requirement: Streaming overlays

Each now-playing poster SHALL carry two overlay banners: a top banner reading
"Currently Streaming" and a bottom banner showing the media details and the
name of the Plex user who is streaming it. The media details SHALL identify the
title, and for an episode SHALL include its show and episode information.

The banners SHALL be sized against the poster they overlay rather than against
the display. Across the range of poster sizes where a fixed banner size fits,
the banners SHALL hold that fixed size. Above that range they SHALL grow in
proportion to the poster, so the overlays keep their visual weight on a large
display. Below that range they SHALL shrink in proportion to the poster,
because the fixed size no longer fits.

Banner text SHALL remain legible when the wall is embedded in a small frame,
such as a dashboard widget, where the frame shrinks but the viewer's distance
to it does not. The wall SHALL NOT require the embedding page to opt in for
this to hold.

Every dimension of the banners — type, padding, spacing, and decoration — SHALL
scale together from a single controlling size, so the banners keep their
internal proportions at every size and cannot drift out of proportion with
themselves. The label's decorative spacing, which the requirement above allows
to give way in a narrow frame, is the sole exception.

The "Currently Streaming" label SHALL render on a single line at every frame
size the wall supports, and its wording SHALL NOT change to achieve this. Where
the label's width and the banner type compete for a narrow frame, the label's
decorative spacing SHALL give way before the type does.

The banners SHALL NOT dominate the poster: they exist to label it, and the
poster SHALL remain the primary subject of the tile.

#### Scenario: Overlays on a now-playing poster
- **WHEN** the wall shows a now-playing poster
- **THEN** a top banner reads "Currently Streaming" and a bottom banner shows
  the media details and the streaming user's name

#### Scenario: Episode details
- **WHEN** the now-playing item is a TV episode
- **THEN** the details identify the show and the episode being watched

#### Scenario: Overlays keep their proportions across display sizes
- **WHEN** the wall is shown on displays large enough that the banners have
  resumed growing, or in frames small enough that they have not yet reached
  their fixed size
- **THEN** the banner text occupies the same proportion of the poster on each,
  rather than growing or shrinking relative to it

#### Scenario: Overlays hold one size across ordinary displays
- **WHEN** the wall is shown full-screen on displays ranging from a phone up to
  a 1080p monitor
- **THEN** the banner text renders at the same size on each, rather than
  shrinking as the display gets smaller

#### Scenario: Overlays stay legible in a small embedded frame
- **WHEN** the wall is embedded in a frame too small for the banners to hold
  their fixed size, such as a 350px-square dashboard widget
- **THEN** the banner text renders larger than its share of the poster alone
  would give it, remaining legible at the distance the host display is viewed
  from

#### Scenario: The streaming label stays on one line
- **WHEN** the wall is embedded in a frame at the small end of the supported
  range
- **THEN** the "Currently Streaming" label fits on a single line within the
  poster's width, its decorative letter-spacing and padding reduced as needed to
  do so, and its wording unchanged

#### Scenario: Banners keep their internal proportions
- **WHEN** the banners change size for any reason
- **THEN** their type, padding, spacing, and decoration all change together
  from one controlling size, preserving the layout they have at every other
  size, save for the label's decorative spacing in a narrow frame

### Requirement: Single vs. multiple streams

When exactly one qualifying session is active, the wall SHALL hold static on
that stream's poster. When more than one qualifying session is active, the wall
SHALL cycle through the now-playing posters, one at a time. The wall SHALL NOT
merge sessions: two sessions playing the same title SHALL appear as two
separate now-playing posters, each labeled with its own streaming user.

#### Scenario: One stream holds static
- **WHEN** exactly one qualifying session is active
- **THEN** the wall shows that stream's poster without cycling

#### Scenario: Multiple streams cycle
- **WHEN** more than one qualifying session is active
- **THEN** the wall cycles through the now-playing posters one at a time

#### Scenario: Same title is not deduplicated
- **WHEN** two sessions are playing the same title
- **THEN** the wall shows two separate now-playing posters, each with its own
  streaming user

### Requirement: Live TV placeholder

When a qualifying session is Live TV, the wall SHALL show a bundled placeholder
poster in place of library art, presented with the same streaming overlays. The
details SHALL include the program and channel when the session provides them,
and otherwise SHALL indicate that Live TV is playing.

A session SHALL be treated as Live TV whenever Plex marks it as live, regardless
of the media type Plex reports for it. Live television delivered through a DVR
tuner is commonly reported as a movie or an episode rather than as a clip, and
such a session SHALL receive the Live TV placeholder and Live TV details rather
than being presented as a library item.

#### Scenario: Live TV stream
- **WHEN** a qualifying session is Live TV
- **THEN** the wall shows a placeholder poster with the "Currently Streaming"
  and details overlays

#### Scenario: Live TV details when available
- **WHEN** a Live TV session provides a program and channel
- **THEN** the details show the program and channel

#### Scenario: DVR session reported as a movie or episode
- **WHEN** Plex reports a live session with a media type of movie or episode
- **THEN** the wall treats it as Live TV, showing the placeholder poster and Live
  TV details rather than resolving library art for it

### Requirement: Music is excluded

Music playback SHALL NOT trigger now-playing mode or appear on the wall. A
session that is only music SHALL be ignored when deciding whether any stream is
active. This SHALL hold even when Plex marks the music session as live, so live
radio does not take over the display.

#### Scenario: Music does not take over
- **WHEN** the only active Plex session is music playback
- **THEN** the wall continues showing random posters and shows no now-playing
  poster for the music

#### Scenario: Live music does not take over
- **WHEN** the only active Plex session is music that Plex marks as live
- **THEN** the wall continues showing random posters and shows no now-playing
  poster for it

### Requirement: Now-playing poster source

The wall SHALL obtain each now-playing poster from Plex for the item being
streamed rather than requiring the item to have been imported into the library.
A movie SHALL use its own poster and an episode SHALL use its show's poster.

#### Scenario: Poster for an un-imported item
- **WHEN** a streaming item has never been imported into the library
- **THEN** the wall still shows its poster, obtained from Plex

#### Scenario: Episode uses the show poster
- **WHEN** the now-playing item is a TV episode
- **THEN** the wall shows the show's poster

### Requirement: Wall is publicly accessible

The wall page and its supporting endpoints — random poster batches, active
streams, and now-playing posters — SHALL be reachable without authentication so
the wall can run on an unattended display without anyone signing in on the
device. These endpoints expose only poster art and now-playing details; they
SHALL NOT perform or expose any action that changes the library or the server.

Every poster address the wall gives itself SHALL be fetchable by a display that
has no session. Naming the batch endpoint alone is not enough: it answers with
addresses, and a wall that can list its posters but not load them is blank. This
was the defect — the batch pointed at the gallery's poster route, which is behind
the login, so an unattended wall failed every frame of its rotation. It went
unnoticed because now-playing art came from an endpoint that was already public,
so the wall looked correct while anything was streaming and went dark only when
it fell back to the rotation.

The route serving them SHALL refuse any category the wall does not draw from.
Making the rotation work must not turn into a way to read the rest of the library
without signing in, so the refusal and the rotation SHALL read from the same list
of categories — a category cannot become publicly readable without also appearing
on the wall.

That route SHALL also refuse the poster of a title hidden from the wall, for the
same reason: what the wall does not show is not published by its address.

The gallery's own poster route SHALL remain behind authentication. The two are
separate addresses for the same file precisely so that the wall's need does not
widen the gallery's exposure.

#### Scenario: Wall opens without signing in
- **WHEN** an unauthenticated visitor opens the wall
- **THEN** the system serves the wall instead of redirecting to login

#### Scenario: Now-playing endpoints are reachable without signing in
- **WHEN** an unauthenticated visitor requests the active-streams data or a
  now-playing poster
- **THEN** the system serves it instead of redirecting to login

#### Scenario: Every poster the wall lists can be fetched without a session
- **WHEN** an unauthenticated display requests each poster address returned by
  the random batch endpoint
- **THEN** the system serves an image for every one of them

#### Scenario: The wall's poster route refuses categories the wall does not show
- **WHEN** an unauthenticated visitor requests a poster from a category the wall
  does not draw from, using the wall's poster route
- **THEN** the system refuses it, even though the file exists

#### Scenario: The wall's poster route refuses a hidden title
- **WHEN** an unauthenticated visitor requests the poster of a hidden title, using
  the wall's poster route
- **THEN** the system refuses it, even though the file exists

#### Scenario: Hiding is not possible from the wall
- **WHEN** a request without a session tries to hide or show a title
- **THEN** the system redirects to login and nothing changes

#### Scenario: The gallery's poster route still requires a session
- **WHEN** an unauthenticated visitor requests a poster by the gallery's address
- **THEN** the system redirects to login

### Requirement: A now-playing tile always shows a poster

A now-playing tile SHALL always render a poster image. When the poster for a
streaming item cannot be obtained — because the session carries no usable poster
reference, because the reference cannot be resolved, or because the image fails
to load — the wall SHALL show the bundled placeholder in its place rather than
an empty frame. The overlays SHALL remain visible in every such case, so the
viewer still sees what is streaming and who is streaming it.

#### Scenario: Poster reference cannot be resolved
- **WHEN** the wall requests a now-playing poster whose reference the system
  cannot resolve to a Plex image
- **THEN** the system serves the placeholder poster instead of reporting an
  error

#### Scenario: Poster image fails to load
- **WHEN** a now-playing poster image fails to load in the wall page
- **THEN** the wall shows the placeholder poster in that tile with its overlays
  intact, and never shows an empty frame

#### Scenario: Session carries no poster reference
- **WHEN** a qualifying session provides no poster reference, or one that is not
  a Plex library image
- **THEN** the wall shows the placeholder poster for that session

#### Scenario: A stand-in placeholder does not outlast the failure
- **WHEN** a now-playing poster is temporarily unavailable, the wall shows the
  placeholder in its stead, and the poster then becomes available again
- **THEN** the wall shows the real poster on a subsequent rotation rather than
  continuing to show the placeholder

#### Scenario: The Live TV placeholder is not treated as a failure
- **WHEN** the wall shows the placeholder because a session is Live TV rather
  than because a poster could not be obtained
- **THEN** the system may serve it from cache, since it is the intended art for
  that session rather than a stand-in for a missing one

### Requirement: The wall shows works

The wall's random rotation SHALL draw only from the poster categories that
represent a work in the library: Movies and TV Shows. TV Seasons and Collections
SHALL NOT appear on the wall — a season is a subdivision of a work and a
collection is a grouping of works, and the wall exists to show the works
themselves.

The pool SHALL be defined as the set of categories that are works, rather than
as the full set of categories minus those excluded, so that a poster category
introduced later does not appear on the wall until it is deliberately named a
work.

This narrowing applies to the random rotation only. Seasons and collections
remain fully available everywhere else in the library, and the now-playing
takeover is unaffected — it obtains its posters from Plex rather than from these
categories.

#### Scenario: Seasons are not shown

- **WHEN** the wall requests posters and the library contains TV Season posters
- **THEN** no TV Season poster is returned

#### Scenario: Collections are not shown

- **WHEN** the wall requests posters and the library contains Collection posters
- **THEN** no Collection poster is returned

#### Scenario: Movies and shows are shown

- **WHEN** the wall requests posters and the library contains Movie and TV Show
  posters
- **THEN** posters from both categories are returned

#### Scenario: Only excluded categories are imported

- **WHEN** the library contains TV Season and Collection posters but no Movie or
  TV Show posters
- **THEN** the wall returns no posters and shows its message that there is
  nothing to display yet

#### Scenario: Seasons and collections remain in the library

- **WHEN** TV Season and Collection posters are excluded from the wall
- **THEN** they remain listed, searchable, and editable in the gallery as before

### Requirement: A title can be hidden from the wall
The system SHALL let a signed-in user hide an individual movie or TV show from
the Poster Wall and show it again. A hidden title SHALL NOT appear in the random
rotation or as a now-playing poster. Hiding SHALL affect the wall only.

#### Scenario: Hidden title leaves the rotation
- **WHEN** a movie or show is hidden and the wall requests a batch of posters
- **THEN** no poster for that title is in the batch
- **AND** the batch is filled from the titles that are not hidden

#### Scenario: Shown again
- **WHEN** a hidden title is shown again
- **THEN** later batches can include its poster

#### Scenario: Importing is unaffected
- **WHEN** a manual or scheduled import covers a hidden title
- **THEN** its poster is imported, updated or skipped exactly as if it were not
  hidden
- **AND** the title is still hidden afterwards

#### Scenario: The library is unaffected
- **WHEN** a title is hidden from the wall
- **THEN** its poster is still listed, searchable and editable in the gallery, and
  can still be sent to and fetched from Plex

### Requirement: A hidden title is recognised by its Plex identity
A hidden title SHALL be recognised by its Plex rating key, or by its media type
together with its TMDB id where one is recorded. Either match SHALL be enough. It
SHALL NOT be recognised by its title or filename. Showing a title again SHALL
clear every record that matches it.

#### Scenario: Renamed title stays hidden
- **WHEN** a hidden title is renamed in Plex and imported again
- **THEN** it is still hidden

#### Scenario: Title re-added to Plex stays hidden
- **WHEN** a hidden title with a recorded TMDB id is removed from Plex, added
  again under a new rating key, and imported
- **THEN** it is still hidden

#### Scenario: Copies in two libraries are one title
- **WHEN** the same film is in two libraries with the same TMDB id and one copy is
  hidden
- **THEN** neither copy appears on the wall
- **AND** showing either copy again shows both

#### Scenario: A movie and a show sharing a number are different titles
- **WHEN** a movie is hidden and a TV show has the same TMDB id
- **THEN** the show still appears on the wall

#### Scenario: Title without a TMDB id
- **WHEN** a title with no recorded TMDB id is hidden
- **THEN** it is recognised by its rating key

### Requirement: Hidden titles outlive the database
The record of hidden titles SHALL be kept in the data directory, outside the
SQLite database. A missing or unreadable record SHALL mean that nothing is hidden,
and SHALL NOT stop the wall or the gallery from working. A change that could not
be stored SHALL be reported to the user as a failure.

#### Scenario: Database deleted
- **WHEN** the database is deleted and the library is imported again
- **THEN** titles hidden beforehand are still hidden

#### Scenario: Damaged record
- **WHEN** the record of hidden titles cannot be read
- **THEN** the wall and gallery work as if nothing were hidden, and the problem is
  logged
- **AND** a later change does not destroy the damaged file

#### Scenario: Changes made close together
- **WHEN** several titles are hidden in quick succession
- **THEN** every one of them is hidden

#### Scenario: The change cannot be stored
- **WHEN** a user hides a title and the record cannot be written
- **THEN** the user is told it was not hidden
