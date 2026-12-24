# Spec Delta

## ADDED Requirements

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

## MODIFIED Requirements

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
