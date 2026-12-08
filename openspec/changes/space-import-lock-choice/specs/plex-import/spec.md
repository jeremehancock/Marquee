# Spec Delta

## ADDED Requirements

### Requirement: The poster lock choice is set apart from the re-download option
On the import screen, the Plex poster lock section SHALL be separated from the
re-download option above it by at least the space that separates the screen's
other sections, on desktop and in the phone import tray, so the re-download
option does not read as part of the lock section.

#### Scenario: Desktop spacing
- **WHEN** the import screen renders on desktop with a selection complete
- **THEN** the space between the re-download option and the poster lock section
  is at least the space between Step 2 and the re-download option

#### Scenario: Phone tray spacing
- **WHEN** the import screen renders in the phone import tray with a selection
  complete
- **THEN** the space between the re-download option and the poster lock section
  is at least the space between the tray's other sections
