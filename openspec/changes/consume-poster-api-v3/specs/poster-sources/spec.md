# Spec Delta

## ADDED Requirements

### Requirement: A candidate's creator is always named with it
Where the poster source names the creator of a candidate, the system SHALL show
that name as visible text with the candidate, both in the results grid and in the
full-screen preview. The name SHALL be shown in full, and SHALL NOT be available
only through a tooltip. If the name cannot be shown, the candidate SHALL NOT be
shown either.

#### Scenario: The creator is named in the results
- **WHEN** a user views Find Posters results containing a candidate whose creator
  the source named
- **THEN** that creator's name is visible with that candidate, without hovering
  or opening it

#### Scenario: The creator is named in the full-screen preview
- **WHEN** a user opens the full-screen preview of a candidate whose creator the
  source named
- **THEN** the preview shows that creator's name, and keeps showing it while the
  user is asked to confirm the change

#### Scenario: A long name is not cut off
- **WHEN** a creator's name is wider than the candidate it belongs to
- **THEN** the name wraps onto another line rather than being shortened

#### Scenario: Previewing a second candidate
- **WHEN** a user previews a candidate with a named creator, closes it, and
  previews one without
- **THEN** the second preview shows no creator's name

### Requirement: Naming a creator depends only on the name being present
The system SHALL decide whether to show a creator's name from whether the
candidate carries one. It SHALL NOT decide from which service supplied the
candidate, whether it carries a source address, or whether it is marked as
requiring attribution. A candidate with no named creator SHALL show no creator
text and leave no empty space for one.

#### Scenario: A creator without a source address
- **WHEN** the source returns a candidate that names a creator but has no source
  address
- **THEN** the creator's name is shown and no link is offered

#### Scenario: A creator from an unrecognized service
- **WHEN** the source returns a candidate that names a creator, from a service
  Marquee does not recognize
- **THEN** the creator's name is shown

#### Scenario: No creator named
- **WHEN** a candidate names no creator
- **THEN** nothing is shown in the name's place

### Requirement: A search asks for the largest result the source allows
A Find Posters search SHALL ask the poster source for the largest number of
candidates it will return, currently 500, rather than relying on the source's
smaller default. The source ranks all services together before cutting the list,
so a small limit can remove every candidate a service supplied, which looks the
same as that service having none.

#### Scenario: A popular title keeps every service
- **WHEN** a user searches for a title with more candidates than the source's
  default limit but fewer than its largest
- **THEN** every service that has artwork for the title has a section, and no
  candidate is missing because of the limit

#### Scenario: Every search asks for the largest result
- **WHEN** a user searches for a poster of any media type
- **THEN** the request asks for up to 500 candidates

### Requirement: A reduced-size image that cannot be shown falls back to the full-size one
Where a candidate's reduced-size image cannot be displayed in the results grid,
the system SHALL try its full-resolution image once before treating the
candidate's image as failed. The placeholder SHALL continue until that second
attempt loads or fails.

#### Scenario: The browser does not support the reduced-size format
- **WHEN** a candidate's reduced-size image is in a format the browser cannot
  display
- **THEN** the grid shows the candidate's full-resolution image instead

#### Scenario: Both images fail
- **WHEN** neither the reduced-size nor the full-resolution image can be displayed
- **THEN** the placeholder animation stops and no further attempt is made

#### Scenario: There is no separate reduced-size image
- **WHEN** a candidate has only a full-resolution image and it fails to load
- **THEN** the placeholder animation stops without requesting it again

## MODIFIED Requirements

### Requirement: Find Posters candidates are grouped by the service that supplied them
The Find Posters tab SHALL present its candidates in labelled sections, one for
each service that supplied at least one of them: TMDB, TVDB, fanart.tv, TVmaze,
and Mediux.

The services are not interchangeable to the people choosing between them —
fanart.tv is where textless artwork is found, TMDB where language variants are,
TVDB where a show's own artwork is, TVmaze where a season's own artwork is,
Mediux where artist-made sets are — so
which service supplied a candidate is a distinction a user acts on, not an
implementation detail.

The TVDB section is TheTVDB. Section headings are presented in upper case, and
the service's own camel-cased spelling does not survive that — "THETVDB" reads
as a run of letters. The shorter form is used in the heading for that reason
only. The provider attribution SHALL continue to credit the service by its own
name, which it does as a logo, so the two forms never meet as words on screen.
TVmaze and Mediux need no such shortening: upper-cased each is one word, still
legible as the service's name.

Sections SHALL appear in the same order for every item: TMDB, then TVDB, then
fanart.tv, then TVmaze, then Mediux. A user who learns where a service's posters sit SHALL
find them in the same place on the next item. This is the order in which the
poster provider attribution credits those same five services, and the two SHALL
NOT disagree; the section order SHALL be defined in a way that records that it
follows the attribution.

Within a section, candidates SHALL remain in the order the poster source
returned them. The source ranks across all five services at once, so the leading
candidate overall is not necessarily the first one on screen; that is the accepted
cost of a section order that does not move.

Each section's heading SHALL name its service and SHALL show how many candidates
the section holds, in the same form as the Plex Posters tab's group headings — a
section label rather than a line of prose. The tab SHALL NOT show a total across
sections; the per-section counts are the whole of what is offered.

Each section SHALL be shown only when it has candidates, so a service that
returned nothing for an item leaves no empty heading behind. TVmaze covers
television only, so on a movie or a collection its section is simply absent,
which is the ordinary case of this rule rather than a special one.

While a section's candidates are on screen, its heading SHALL remain visible as
the user scrolls, and SHALL leave with its own section.

A candidate whose supplying service is not one of the five named, or which
reports no service at all, SHALL still be shown, in a section following all the
named ones. The system SHALL NOT discard such a candidate: dropping it would be
indistinguishable from that service having no artwork, and nothing would report
it.

#### Scenario: Candidates are split by supplying service
- **WHEN** a user views Find Posters results drawn from more than one service
- **THEN** the candidates appear in separate labelled sections, each holding only
  the candidates that service supplied

#### Scenario: Section order is the same for every item
- **WHEN** a user views Find Posters results for one item and then for another
- **THEN** the sections appear in the same order both times — TMDB, then
  TVDB, then fanart.tv, then TVmaze, then Mediux — regardless of how many
  candidates each holds

#### Scenario: Section order matches the provider attribution
- **WHEN** the section order is compared with the order the poster provider
  attribution credits those services in
- **THEN** the two agree

#### Scenario: TVmaze supplies a section for a show
- **WHEN** a user views Find Posters results for a show or a season and TVmaze
  supplied candidates for it
- **THEN** those candidates appear under their own TVmaze heading, after
  fanart.tv and before Mediux

#### Scenario: Mediux supplies a section for every media type
- **WHEN** a user views Find Posters results for a movie, show, season or
  collection and Mediux supplied candidates for it
- **THEN** those candidates appear under their own Mediux heading, after every
  other named section

#### Scenario: Each heading names its service and counts its candidates
- **WHEN** a user views a Find Posters result with sections present
- **THEN** each heading reads as a section label that names the service and shows
  how many candidates that section holds

#### Scenario: No total across sections is shown
- **WHEN** a user views a Find Posters result
- **THEN** no combined count of all candidates is shown alongside the sections

#### Scenario: Order within a section is the source's
- **WHEN** a user views the candidates inside one section
- **THEN** they appear in the order the poster source returned them, with none
  re-ranked or re-ordered within that section

#### Scenario: A service that supplied nothing is omitted
- **WHEN** one of the named services returns no candidates for an item
- **THEN** no heading for that service is shown, and no empty section is left in
  its place

#### Scenario: A heading stays visible while its section is scrolled
- **WHEN** a user scrolls through a long section of candidates
- **THEN** that section's heading remains visible, and the candidates pass behind
  it

#### Scenario: The visible heading is always the right one
- **WHEN** a user scrolls from one section into the next
- **THEN** the heading that is showing is the one belonging to the candidates on
  screen

#### Scenario: An unrecognised service is still shown
- **WHEN** the poster source returns a candidate attributed to a service the
  system does not recognise, or with no service given
- **THEN** that candidate is still shown and can still be applied, in a section
  after every named one

#### Scenario: Applying is unchanged by grouping
- **WHEN** a user activates a candidate in any section
- **THEN** it opens in the full-screen preview and is applied through the same
  confirmation as before, whichever section it came from
