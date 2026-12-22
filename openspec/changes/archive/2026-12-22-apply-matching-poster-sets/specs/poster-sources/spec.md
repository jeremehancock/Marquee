## ADDED Requirements

### Requirement: A candidate that belongs to a set offers the matching set
When the poster source reports that a candidate belongs to a set, its full-screen
preview SHALL offer to view that set. The offer SHALL depend only on the candidate
carrying a set, never on which service supplied it, with one exception: a film's own set
holds a poster for that film alone, so it SHALL be offered only when the library has
another copy of the film to change. The set SHALL be requested only
when the user asks for it, and viewing it SHALL change nothing.

#### Scenario: Candidate in a set
- **WHEN** a user previews a candidate that belongs to a set
- **THEN** the preview offers "View matching set" beside the action for that poster

#### Scenario: Candidate in no set
- **WHEN** a user previews a candidate that carries no set
- **THEN** no such action is shown

#### Scenario: A film's own set, with one copy of the film
- **WHEN** a user previews a candidate that belongs to a film's own set, and their
  library has one copy of that film
- **THEN** no such action is shown

#### Scenario: A film's own set, with two copies of the film
- **WHEN** a user previews the same candidate, and their library has the film in both an
  HD and a 4K library
- **THEN** the preview offers "View matching set"

#### Scenario: The set cannot be loaded
- **WHEN** a user opens a matching set and it cannot be retrieved
- **THEN** the system says why, distinguishing a set that no longer exists from a
  service that is unavailable or busy, and the single poster can still be applied

### Requirement: A set is matched to the library by identifier
The system SHALL offer a set's poster only for library items it identifies as the same
work: films and shows by TMDB identifier, and seasons by their show's TMDB identifier
together with the season number. It SHALL NOT match by title. The item the user
started from SHALL be matched to the poster they were previewing even when it has no
recorded identifier.

Every matching copy SHALL be offered, naming its library when more than one library
holds a match. Items in an excluded library SHALL NOT be offered.

#### Scenario: A show and its seasons
- **WHEN** a user opens a show's set that covers the show, Specials and five seasons,
  and their library has the show and seasons 1 to 3
- **THEN** the show and those three seasons are offered, and nothing else

#### Scenario: The same film in two libraries
- **WHEN** a set covers a film the user has in both an HD and a 4K library
- **THEN** both copies are offered, each naming its library

#### Scenario: An item with no identifier
- **WHEN** a library item other than the starting one has no recorded TMDB identifier
- **THEN** it is not offered, even if its title matches

#### Scenario: Starting from an item with no identifier
- **WHEN** the starting item has no recorded TMDB identifier, and the poster previewed
  for it is in the set
- **THEN** that item is offered with that poster

#### Scenario: Excluded library
- **WHEN** a matching film is in a library the user has excluded
- **THEN** it is not offered

### Requirement: A collection is selected only when its name agrees
A Plex collection has no TMDB identifier, so the system SHALL offer a set's collection
poster for each collection that holds a film the set matched. It SHALL select that
collection to begin with only when its name agrees with the set's collection, ignoring
case, punctuation and a trailing "Collection", or when the user started from it.

#### Scenario: Collection with the same name
- **WHEN** a set for "The Matrix Collection" is opened and the library has a collection
  named "The Matrix" holding those films
- **THEN** that collection is offered and selected

#### Scenario: The user's own mix of films
- **WHEN** a collection named "Sci-Fi Favorites" also holds one of the set's films
- **THEN** it is offered but not selected

### Requirement: A matching set is reviewed before it is applied
Before anything changes, the system SHALL show each offered item with its current
poster and its new one, and SHALL let the user leave any of them out. Items SHALL be
selected to begin with, except as stated for collections. The action that applies them
SHALL say how many posters it will change and SHALL be unavailable when none is
selected.

The user SHALL be able to open any poster in the review full screen, current or new,
without changing what is selected. A new poster shown this way SHALL name its creator
and link to its source page when it has them. Closing it SHALL return to the review as
it was.

Related library items the set has no poster for SHALL be listed as not covered. Closing
the review SHALL change nothing. It SHALL return the user to the preview, unless posters
from the set were changed, in which case it SHALL close the preview and the change dialog
as well, as changing a single poster does.

#### Scenario: Leaving one out
- **WHEN** a user unticks one of six offered items and applies the set
- **THEN** the action reads as changing five posters, and the sixth is not changed

#### Scenario: Looking at a poster full screen
- **WHEN** a user unticks one item, opens another item's new poster full screen, and
  closes it
- **THEN** the poster was shown full screen with its creator's name, the review is still
  open, and the same items are selected as before

#### Scenario: A season the set does not cover
- **WHEN** a set covers seasons 1 to 5 and the library has season 6 of that show
- **THEN** season 6 is listed as not in the set and cannot be selected

#### Scenario: Nothing else matches
- **WHEN** a set has several posters and only the item the user started from is covered
- **THEN** the review says that the set has other posters, but none for anything else in
  the library

#### Scenario: A set of one poster
- **WHEN** the set was read in full and holds only the poster the user was previewing
- **THEN** the review says that it is the only poster in the set

#### Scenario: An incomplete set
- **WHEN** the poster source reports that some of the set could not be read
- **THEN** the review says that posters may be missing and shows the ones it has

#### Scenario: Closing the review
- **WHEN** a user closes the review without applying
- **THEN** no poster is changed and the preview they came from is still open

#### Scenario: Closing the review after applying
- **WHEN** a user applies a set, at least one poster is changed, and they close the review
- **THEN** the preview and the change dialog close too, and the gallery is shown

#### Scenario: Closing the review after every poster failed
- **WHEN** a user applies a set, no poster could be changed, and they close the review
- **THEN** the preview they came from is still open

### Requirement: Applying a set changes each poster independently
The system SHALL apply the selected posters one at a time, each under the same rules as
a poster changed on its own: the same address and image checks, replacement in place,
and upload and lock in Plex when linked. It SHALL show each item's result as it is
known. A failure SHALL NOT stop the remaining items or undo the finished ones.

The user SHALL be able to stop, which lets the poster in progress finish and starts no
more. The review SHALL NOT close while posters are being changed, and a second run SHALL
NOT start. Afterwards it SHALL report how many were changed, stored but not sent to
Plex, and failed, and SHALL offer to retry only the failed ones.

#### Scenario: Every poster applied
- **WHEN** a user applies six selected posters and all succeed
- **THEN** each is stored, sent to Plex and locked, each is shown as changed, and the
  gallery shows the new posters

#### Scenario: One poster fails
- **WHEN** the third of six posters is larger than the upload limit
- **THEN** that item shows the reason and keeps its old poster, and the other five are
  changed

#### Scenario: Stored but not sent
- **WHEN** a poster is stored but Plex cannot be reached
- **THEN** that item is reported as stored but not sent, distinctly from both success
  and failure

#### Scenario: Retrying
- **WHEN** a user retries after one of six posters failed
- **THEN** only that poster is attempted again

#### Scenario: Stopping partway
- **WHEN** a user stops while the third of six posters is being changed
- **THEN** the third finishes, the last three are not changed, and the result says so

#### Scenario: Pressed twice
- **WHEN** a user activates the apply action twice in quick succession
- **THEN** each poster is changed only once

### Requirement: Correcting an identifier leaves an item's other facts alone
When a search corrects an item's recorded TMDB identifier, the system SHALL change only
that identifier. The item SHALL keep everything else recorded for it, including the show
or collections it belongs to.

#### Scenario: A corrected film stays in its collection
- **WHEN** a search corrects the identifier of a film that belongs to a collection
- **THEN** Related posters for that film still opens the collection

## MODIFIED Requirements

### Requirement: Preview and apply a found poster
The system SHALL let a user open any candidate full screen to inspect it before
committing, and SHALL apply a candidate only through an explicit confirmation
taken from that preview, or from the review of a matching set reached through it.
Applying replaces the poster in place and, when linked and configured, pushes it to
Plex and locks it. Where the source supplies a
reduced-size preview image for a candidate, the system SHALL use it for the
candidate grid, and SHALL use the full-resolution image when inspecting a
candidate full screen and when applying it.

Applying a single candidate is a two-step commitment rather than a single action on the grid: a
candidate in the grid is activated to inspect it full screen, the preview offers
to use that candidate, and using it asks for a final confirmation before the
poster is changed. The user SHALL be able to abandon the change at either step
without the poster being altered.

This full-screen preview is the same one the change dialog's Upload and From URL
tabs use for their replacements, and it behaves identically for all three:
abandoning it SHALL leave the change dialog it was opened from standing, so that
a dismissal never discards what the user supplied on another tab.

#### Scenario: Preview then apply
- **WHEN** a user views the found-poster results
- **THEN** they can open a candidate full screen to inspect it, and apply it
  only from that full-screen preview or from the matching set it offers

#### Scenario: Found-poster action label
- **WHEN** a user is previewing a candidate full screen
- **THEN** the action that applies it is labelled "Use this poster", and the
  confirmation it asks for is labelled "Change poster"

#### Scenario: Applying requires a confirmation
- **WHEN** a user chooses to use the candidate they are previewing
- **THEN** the system asks for a final confirmation, and the poster is changed
  only once that confirmation is given

#### Scenario: Abandoning the preview leaves the poster unchanged
- **WHEN** a user closes the preview, or declines the final confirmation
- **THEN** the poster is not changed and the user is returned to the results

#### Scenario: Escape closes only the preview
- **WHEN** a user presses Escape while previewing a candidate
- **THEN** the preview closes and the change dialog behind it stays open on the
  Find Posters results

#### Scenario: Apply a candidate
- **WHEN** a user confirms applying a candidate poster from the results
- **THEN** the system fetches that image, overwrites the poster's file, and (when
  linked) uploads it to Plex and locks it

#### Scenario: Grid uses reduced-size images where available
- **WHEN** the results contain candidates for which the source supplied a
  reduced-size image
- **THEN** the candidate grid loads those images rather than the full-resolution
  originals

#### Scenario: Applying uses the full-resolution image
- **WHEN** a user applies a candidate whose grid image was a reduced-size preview
- **THEN** the system fetches and stores the full-resolution image, not the
  preview

### Requirement: A candidate's creator is named before it can be used
Where the poster source names the creator of a candidate, the full-screen preview
SHALL show that name as visible text, in full, and SHALL NOT offer it only through
a tooltip. A candidate SHALL NOT be applied by any route that does not show the
name first. The results grid is not required to show it.

The review of a matching set SHALL meet the same rule: it SHALL show the set's creator
as visible text, in full, and SHALL keep it visible while the list of posters scrolls.

#### Scenario: The creator is named in the full-screen preview
- **WHEN** a user opens the full-screen preview of a candidate whose creator the
  source named
- **THEN** the preview shows that creator's name, and keeps showing it while the
  user is asked to confirm the change

#### Scenario: The preview cannot be skipped
- **WHEN** a user chooses a candidate from the results grid
- **THEN** the full-screen preview opens, and the candidate can be applied only
  from there or from the matching set it offers

#### Scenario: A long name is not cut off
- **WHEN** a creator's name is wider than the space beside the link
- **THEN** the name wraps onto another line rather than being shortened

#### Scenario: Previewing a second candidate
- **WHEN** a user previews a candidate with a named creator, closes it, and
  previews one without
- **THEN** the second preview shows no creator's name

#### Scenario: The creator is named in a matching set
- **WHEN** a user opens a matching set and scrolls through its posters
- **THEN** the creator's name stays visible, and no poster can be applied without it
  being shown
