# Spec Delta

## ADDED Requirements

### Requirement: Header brand mark is set off from the page
The header brand mark's square is the page's own colour, so the header SHALL draw a
thin light ring and a soft shadow around it, the border the project family's logos
share. The ring SHALL follow the mark's rounded square exactly, its corner radius
being the same fraction of the mark's width as the square's own corner, so no gap or
overlap shows at the corners.

#### Scenario: Ring and shadow surround the header mark
- **WHEN** a page rendered from the shared layout is shown
- **THEN** the header brand mark is surrounded by a 1px light ring
- **AND** it casts a soft shadow below it

#### Scenario: Ring corners follow the mark's own corners
- **WHEN** the corner radius of the header mark's rounded square is compared with
  the corner radius of its ring
- **THEN** both are the same fraction of the mark's width

#### Scenario: Changing the mark's corner without the ring is detectable
- **WHEN** the corner radius of the square in `public/assets/logo.svg` is changed
  without the ring's corner radius being changed to match
- **THEN** the application-shell test suite fails, rather than the ring silently
  pulling away from the mark's corners
