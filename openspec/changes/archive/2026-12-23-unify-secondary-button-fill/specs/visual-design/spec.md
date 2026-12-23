# Spec Delta

## ADDED Requirements

### Requirement: A secondary button looks the same on every surface
A secondary button SHALL have the same solid fill, border and label colour wherever
it appears: on the page, in a dialog, in a tray and over a full-screen poster. The
fill SHALL differ from each of those surfaces, so the button never depends on what is
behind it to be seen. Navigation entries in the page header are not secondary buttons
and keep their own unfilled treatment.

#### Scenario: From a poster to a dialog
- **WHEN** a user sees Close over a full-screen poster and Cancel in a confirmation
  dialog
- **THEN** both buttons have the same fill, border and label colour

#### Scenario: In a phone tray
- **WHEN** a secondary button is shown in a tray
- **THEN** it has the same fill, border and label colour as in a dialog

#### Scenario: Hovering
- **WHEN** the pointer moves onto a working secondary button in a dialog or over a
  poster, on a device that supports hovering
- **THEN** its fill becomes lighter than its resting fill, by the same amount in both
  places

#### Scenario: Pagination
- **WHEN** the gallery shows page numbers beside the previous and next buttons
- **THEN** the page numbers that are not current have the same fill as those buttons

### Requirement: A destructive button is not outweighed by its neighbour
A button that removes something SHALL have a solid fill tinted with the established
danger colour, wherever it appears, and its label SHALL have a contrast ratio of at
least 4.5:1 against that fill, at rest and on hover.

#### Scenario: Delete beside Cancel
- **WHEN** a confirmation offers Delete and Cancel
- **THEN** both are solid, and Delete is told apart by its red fill and label

#### Scenario: Delete among a poster's actions
- **WHEN** a poster's actions are shown over its card or in the phone tray
- **THEN** Delete has the same red fill as in a confirmation

### Requirement: A switched-off button is not mistaken for a secondary one
A switched-off button SHALL NOT share its fill with a working secondary button. It
SHALL be drawn as a hollow outline with a muted label, in every place a button can
appear.

#### Scenario: Cancel while a change is running
- **WHEN** Cancel is switched off while a poster is being changed
- **THEN** it is drawn hollow with a muted label, unlike a working Cancel

#### Scenario: Switched off in a tray
- **WHEN** a button in a phone tray is switched off
- **THEN** it has the same hollow treatment as in a dialog
