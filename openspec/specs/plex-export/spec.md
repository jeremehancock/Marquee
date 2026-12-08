# Plex Export Specification

## Purpose

The mechanism by which Marquee writes back to Plex: uploading a stored poster to
its linked Plex item, locking the artwork field so a later metadata refresh
cannot overwrite the user's choice, and optionally clearing the Kometa "Overlay"
label.

This capability owns the *write path and its guarantees*. The user-facing
gestures that trigger it — changing a poster, re-sending one, applying a found
poster — belong to `poster-editing` and `poster-sources`. Every export depends
on the item mapping recorded by `plex-import`.

## Requirements

### Requirement: Upload a poster to Plex
The system SHALL upload a stored poster's image to its linked Plex item, so that
Plex uses that image as the item's artwork.

#### Scenario: Linked poster is uploaded
- **WHEN** the system exports a poster that is linked to a Plex item
- **THEN** it uploads the stored image to that Plex item

#### Scenario: Local file is left unchanged
- **WHEN** a poster is exported to Plex
- **THEN** the poster's stored file is unchanged by the export

### Requirement: Lock the poster in Plex
After uploading, the system SHALL lock the item's poster field in Plex so a
later metadata refresh does not replace it.

#### Scenario: Poster is locked after upload
- **WHEN** a poster is successfully sent to Plex
- **THEN** the system locks that item's poster field

### Requirement: Optional Kometa overlay-label removal
When `PLEX_REMOVE_OVERLAY_LABEL` is enabled, the system SHALL remove the
"Overlay" label from the Plex item after updating its poster; when disabled, the
label SHALL be left unchanged.

#### Scenario: Label removed when enabled
- **WHEN** `PLEX_REMOVE_OVERLAY_LABEL` is true and a poster is sent to Plex
- **THEN** the system removes the "Overlay" label from that item

#### Scenario: Label untouched when disabled
- **WHEN** `PLEX_REMOVE_OVERLAY_LABEL` is false and a poster is sent to Plex
- **THEN** the system does not modify the item's labels

### Requirement: Export requires a linked poster
The system SHALL export only posters that are linked to a Plex item, and SHALL
offer export actions only when Plex is configured and the poster is linked.

#### Scenario: Unlinked poster cannot be exported
- **WHEN** an export is attempted for a poster that has no Plex mapping
- **THEN** the system reports that the poster is not linked to Plex and uploads
  nothing

#### Scenario: Action shown for linked posters
- **WHEN** Plex is configured and a poster is linked to a Plex item
- **THEN** the gallery offers a Send-to-Plex action for that poster

#### Scenario: Action hidden for unlinked posters
- **WHEN** a poster has no Plex mapping
- **THEN** the gallery does not offer a Send-to-Plex action for it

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
