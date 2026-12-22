## MODIFIED Requirements

### Requirement: A collection is selected only when its name agrees
A Plex collection has no TMDB identifier, so the system SHALL find collections through
the films the set matched. It SHALL offer a set's collection poster for a collection
holding at least one of those films only when at least one of these is true:

- the collection's name agrees with the set's collection
- more than half of the films recorded in the collection were matched by the set
- the user started from the collection

A collection that meets none of these SHALL NOT be offered, and SHALL NOT be listed as
not covered.

The system SHALL select an offered collection to begin with only when its name agrees
with the set's collection, or when the user started from it. Names SHALL be compared
ignoring case, punctuation and a trailing "Collection".

#### Scenario: Collection with the same name
- **WHEN** a set for "The Matrix Collection" is opened and the library has a collection
  named "The Matrix" holding those films
- **THEN** that collection is offered and selected

#### Scenario: Same name, but the set covers few of its films
- **WHEN** a set for "The Matrix Collection" matches one of the four films in a
  collection named "The Matrix"
- **THEN** that collection is offered and selected

#### Scenario: The user's own mix of films
- **WHEN** a collection named "Will Ferrell" holds twelve films, and a set for "Austin
  Powers Collection" matches two of them
- **THEN** that collection is not offered, and is not listed as not covered

#### Scenario: A renamed collection
- **WHEN** a collection named "Austin Powers Trilogy" holds three films, and a set for
  "Austin Powers Collection" matches all three
- **THEN** that collection is offered but not selected

#### Scenario: Exactly half of the films
- **WHEN** a collection whose name does not agree holds two films, and the set matches
  one of them
- **THEN** that collection is not offered

#### Scenario: Starting from the user's own mix
- **WHEN** a user opens a set from a collection whose name does not agree
- **THEN** that collection is offered and selected, however many of its films the set
  matches
