# Spec Delta

## ADDED Requirements

### Requirement: Closing a finished set is the emphasised action
Once applying a matching set has finished and no poster is left to retry, the
review's Close button SHALL carry the primary emphasis, because it is the only
action left. In every other state of the review, the button that cancels, stops or
closes SHALL keep the secondary emphasis.

#### Scenario: Every poster changed
- **WHEN** a run finishes and every selected poster was changed
- **THEN** Close is the only button in the review's footer and has the primary
  emphasis

#### Scenario: Finished with nothing to retry
- **WHEN** a run ends with no failed posters, but some were left unchanged because
  the user stopped it, or were stored but not sent to Plex
- **THEN** Close has the primary emphasis

#### Scenario: Some posters failed
- **WHEN** a run finishes and at least one poster failed
- **THEN** the retry action has the primary emphasis and Close has the secondary
  emphasis

#### Scenario: A retry succeeds
- **WHEN** a user retries the failed posters and none fail again
- **THEN** the button has the secondary emphasis while the retry runs, and Close
  has the primary emphasis once it finishes

#### Scenario: Nothing was applied
- **WHEN** the review shows Close because the set could not be loaded or has
  nothing to change
- **THEN** Close has the secondary emphasis
