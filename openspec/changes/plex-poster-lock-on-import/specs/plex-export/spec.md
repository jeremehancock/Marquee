# Spec Delta

## ADDED Requirements

### Requirement: Lock or unlock a poster without uploading
The system SHALL be able to lock a linked Plex item's poster field, and to unlock
it, without uploading or selecting an image. Locking or unlocking SHALL change
only that flag in Plex: the poster Plex shows and the poster Marquee stores SHALL
both be unchanged by it.

#### Scenario: Locking keeps the current poster
- **WHEN** the system locks a linked item's poster
- **THEN** Plex marks that item's poster field locked and still shows the same
  poster it showed before

#### Scenario: Unlocking keeps the current poster
- **WHEN** the system unlocks a linked item's poster
- **THEN** Plex marks that item's poster field unlocked and still shows the same
  poster it showed before

#### Scenario: Nothing is uploaded
- **WHEN** the system locks or unlocks a linked item's poster
- **THEN** no image is uploaded to Plex and the poster Marquee stores is unchanged

### Requirement: The documentation explains both ways of locking
The README SHALL explain how imported posters get locked in Plex: the manual
import's lock choice and the auto-import setting. It SHALL state, side by side,
that the manual choice covers every item in the chosen libraries while the
setting covers only posters a scheduled run downloaded, and why they differ.

#### Scenario: The difference is stated, not implied
- **WHEN** a reader looks up how locking works in the README
- **THEN** they find a side-by-side comparison of the manual choice and the
  auto-import setting stating what each one locks and when

#### Scenario: Turning the setting on is not mistaken for locking everything
- **WHEN** a reader enables the auto-import lock setting after following the
  README
- **THEN** the README has already told them it does not lock posters imported
  earlier, and that one manual import with Lock chosen covers those

#### Scenario: The undo is documented
- **WHEN** a reader wants Plex to choose artwork again for posters they locked
- **THEN** the README tells them to run a manual import of those libraries with
  Unlock chosen, and that turning the setting off unlocks nothing

#### Scenario: Unlock is not mistaken for undoing only Lock
- **WHEN** a reader considers running an import with Unlock chosen
- **THEN** the README and the import screen tell them it also unlocks posters
  they applied through Marquee, and the README says Send to Plex locks one again
