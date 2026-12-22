# Spec Delta

## ADDED Requirements

### Requirement: A poster offered in the change dialog can be chosen by keyboard
Every poster offered in the Find Posters and Plex Posters grids SHALL be reachable
by keyboard and SHALL open the same full-screen preview from the keyboard as it
does from a click or a tap.

Each SHALL show a visible indicator while it has keyboard focus, and SHALL have an
accessible name that tells it apart from the other posters in its group.

Where a poster also carries a link to its source, the poster SHALL come before the
link in the tab order, and the two SHALL stay separate controls.

#### Scenario: Choosing a found poster by keyboard
- **WHEN** a user tabs to a poster in the Find Posters grid and presses Enter or
  Space
- **THEN** that poster opens in the full-screen preview, and no source page opens

#### Scenario: Choosing a Plex poster by keyboard
- **WHEN** a user tabs to a poster in the Plex Posters grid and presses Enter or
  Space
- **THEN** that poster opens in the full-screen preview

#### Scenario: Coming back from the preview
- **WHEN** a user opens a poster by keyboard and dismisses the preview without
  changing anything
- **THEN** focus returns to that poster in the grid
