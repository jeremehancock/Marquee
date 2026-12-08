# Spec Delta

## ADDED Requirements

### Requirement: Choose whether an import locks posters in Plex
The import screen SHALL offer a poster lock choice with three options: Leave as
is, Lock, and Unlock. Leave as is SHALL be selected by default and SHALL leave
the import's effect on Plex exactly as it is without the choice: nothing is
written to Plex.

#### Scenario: The default changes nothing in Plex
- **WHEN** the user runs an import without changing the poster lock choice
- **THEN** no item's poster is locked or unlocked in Plex

#### Scenario: Only one option can be chosen
- **WHEN** the user picks Lock and then picks Unlock
- **THEN** Unlock is the only option selected, and an import can never be asked
  to both lock and unlock

### Requirement: Lock or unlock applies to every item the import covers
When the user chooses Lock or Unlock, the import SHALL apply it to every item in
the selected libraries and media types whose import succeeded, whether its
poster was downloaded or skipped as unchanged. An item whose import failed SHALL
NOT be locked or unlocked.

#### Scenario: Unchanged posters are locked too
- **WHEN** the user imports a library they imported before with Lock chosen, and
  every poster is skipped as unchanged
- **THEN** every item in that library is locked in Plex

#### Scenario: Unlock covers the same items
- **WHEN** the user imports a library with Unlock chosen
- **THEN** every item in that library whose import succeeded is unlocked in Plex

#### Scenario: A failed item is left alone
- **WHEN** an item's import fails during an import with Lock chosen
- **THEN** that item's lock in Plex is not changed

#### Scenario: Excluded libraries stay untouched
- **WHEN** an import with Lock chosen is started
- **THEN** no item in an excluded library is locked, however the import was
  started

### Requirement: A failed lock does not fail the import
Locking or unlocking SHALL happen after the item's poster is imported, and a
lock or unlock that Plex refuses SHALL NOT turn a successful import of that item
into a failure, nor stop the import from continuing with the next item.

#### Scenario: Plex refuses one lock
- **WHEN** Plex refuses to lock one item during an import with Lock chosen
- **THEN** that item's poster is still counted as imported or skipped, and the
  import goes on to lock the remaining items

### Requirement: The lock choice appears with the Import action
The poster lock choice SHALL be offered on exactly the condition that makes the
Import action available, and SHALL NOT be offered before it, for the same reason
as the re-download option: a choice that can be set while no import can start
would apply out of sight.

#### Scenario: Not offered before an import can be started
- **WHEN** the import screen has no content type selected, or no library selected
- **THEN** the poster lock choice is not offered

#### Scenario: Offered with the Import action
- **WHEN** the user's selection first becomes complete enough for the Import
  action to be available
- **THEN** the poster lock choice is offered at the same time

#### Scenario: A chosen option is never applied out of sight
- **WHEN** the user chooses Lock and then reduces the selection so that no import
  can be started
- **THEN** no import can run with Lock applied while the choice is off screen,
  and completing a selection again shows the choice with Lock still selected

### Requirement: The import summary reports locking
When an import locked or unlocked posters, its summary SHALL state how many were
locked or unlocked, and how many could not be.

#### Scenario: Locked count is reported
- **WHEN** an import with Lock chosen finishes
- **THEN** the summary states how many posters were locked in Plex

#### Scenario: Refused locks are reported
- **WHEN** Plex refused to lock or unlock one or more items during an import
- **THEN** the summary states how many could not be locked or unlocked

#### Scenario: Nothing is said when nothing was asked
- **WHEN** an import finishes with Leave as is chosen
- **THEN** the summary says nothing about locking
