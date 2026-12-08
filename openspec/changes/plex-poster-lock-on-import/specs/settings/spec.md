# Spec Delta

## MODIFIED Requirements

### Requirement: Auto-import is configured on the settings screen
The system SHALL offer auto-import on the settings screen: whether it is enabled,
which media types it imports, how often it runs, and whether it locks the posters
it imports in Plex.

The controls SHALL take effect without restarting or recreating the container,
like every other setting on the screen. They differ in one way that SHALL be
stated rather than left to be discovered: the rest of the screen applies to the
next request, while these apply to the next scheduled tick, because that is when
anything reads them.

The interval SHALL be offered as the same set of choices the container's schedule
used to encode, so that an install upgrading into this screen finds the schedule
it already had.

The lock setting SHALL be off by default. Where it is offered, the screen SHALL
state that it locks only posters a scheduled run downloads, that it does not lock
posters imported earlier, that turning it off unlocks nothing, and how to unlock
posters: an import with Unlock chosen, which also unlocks posters applied through
Marquee.

#### Scenario: Auto-import is enabled from the browser
- **WHEN** a user enables auto-import and saves
- **THEN** scheduled imports begin without the container being restarted

#### Scenario: Auto-import is disabled from the browser
- **WHEN** a user disables auto-import and saves
- **THEN** no further scheduled import runs, without the container being
  restarted

#### Scenario: The interval is changed
- **WHEN** a user changes how often auto-import runs and saves
- **THEN** the new interval governs from the next scheduled tick

#### Scenario: The screen does not promise the wrong timing
- **WHEN** a user saves an auto-import setting
- **THEN** the screen describes it as taking effect on the next scheduled run
  rather than on the next page load

#### Scenario: The lock setting is off on a new install
- **WHEN** an install starts with no stored settings and no seeding variable for
  the lock setting
- **THEN** the lock setting is off and scheduled imports write nothing to Plex

#### Scenario: The lock setting is turned on from the browser
- **WHEN** a user turns on the lock setting and saves
- **THEN** the next scheduled run locks the posters it downloads, without the
  container being restarted

#### Scenario: The screen says what the lock setting does not cover
- **WHEN** a user views the lock setting on the settings screen
- **THEN** the screen states that it does not lock posters imported earlier and
  that turning it off unlocks nothing

#### Scenario: The screen says how to unlock
- **WHEN** a user views the lock setting on the settings screen
- **THEN** the screen states that an import with Unlock chosen unlocks posters,
  and that it also unlocks posters applied through Marquee
