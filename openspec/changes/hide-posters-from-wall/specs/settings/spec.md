# Spec Delta

## ADDED Requirements

### Requirement: Titles hidden from the wall can be reviewed
The settings screen SHALL have a Poster Wall section listing every title hidden
from the wall, each of which can be selected to be shown again on save. Saving
SHALL change only the titles selected. A title SHALL be listed even when Marquee
no longer holds a poster for it.

Titles SHALL be listed one per row. A list of more than 12 SHALL start collapsed
behind a control that says how many titles are hidden, so that the rest of the
form, including its save button, stays within reach.

#### Scenario: Reviewing hidden titles
- **WHEN** a user opens Settings and titles are hidden from the wall
- **THEN** each is listed by title, in alphabetical order, with whether it is a
  movie or a TV show

#### Scenario: A long list
- **WHEN** a user opens Settings and more than 12 titles are hidden
- **THEN** the list is collapsed, the number of hidden titles is shown, and
  opening it shows every one of them

#### Scenario: A short list
- **WHEN** a user opens Settings and 12 or fewer titles are hidden
- **THEN** every title is shown without opening anything

#### Scenario: Showing a title again
- **WHEN** the user selects a listed title and saves
- **THEN** it can appear on the wall again and is no longer listed

#### Scenario: Saving something else
- **WHEN** the user changes another setting and saves without selecting a title
- **THEN** every hidden title stays hidden

#### Scenario: A page left open
- **WHEN** a title is hidden after the settings page was opened, and that page is
  then saved
- **THEN** the title is still hidden

#### Scenario: Title no longer in the library
- **WHEN** a hidden title has been removed from Plex and its poster deleted
- **THEN** it is still listed and can be cleared

#### Scenario: Nothing hidden
- **WHEN** no title is hidden
- **THEN** the section says so and says where to hide one

#### Scenario: A refused submission
- **WHEN** a submission is refused because another field is invalid
- **THEN** no title is shown again, and the titles selected are still selected
  and in view, however long the list is
