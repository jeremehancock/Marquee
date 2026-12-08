# Spec Delta

## ADDED Requirements

### Requirement: A scheduled run locks the posters it downloaded
When the lock setting is on, a scheduled import SHALL lock in Plex each poster it
downloaded, whether the item was new or its poster had changed. It SHALL NOT
lock or unlock a poster it skipped as unchanged, or one whose import failed. When
the setting is off, a scheduled import SHALL write nothing to Plex.

#### Scenario: A new item is locked
- **WHEN** the lock setting is on and a scheduled run imports an item for the
  first time
- **THEN** that item's poster is locked in Plex

#### Scenario: A changed poster is locked
- **WHEN** the lock setting is on and a scheduled run downloads a poster that
  changed in Plex since the last import
- **THEN** that item's poster is locked in Plex

#### Scenario: A quiet run sends nothing
- **WHEN** the lock setting is on and every poster in a scheduled run is skipped
  as unchanged
- **THEN** the run locks nothing in Plex

#### Scenario: A poster the user unlocked stays unlocked
- **WHEN** the user unlocks a poster in Plex and a later scheduled run skips it
  as unchanged
- **THEN** that poster stays unlocked

#### Scenario: The setting is off
- **WHEN** the lock setting is off and a scheduled run downloads new or changed
  posters
- **THEN** no poster is locked or unlocked in Plex

### Requirement: Turning the lock setting off unlocks nothing
Turning the lock setting off SHALL only stop later scheduled runs from locking.
It SHALL NOT unlock any poster that is already locked in Plex.

#### Scenario: Locks survive the setting being turned off
- **WHEN** the user turns the lock setting off after scheduled runs have locked
  posters
- **THEN** those posters stay locked in Plex
