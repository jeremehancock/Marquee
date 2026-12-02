## MODIFIED Requirements

### Requirement: The poster search service is named to users
The product documentation SHALL identify tvtime.dev as the hosted poster
search service that backs Find Posters, as a general statement only — it SHALL
NOT document the service's endpoints, request or response formats, or internal
behavior, and it SHALL NOT elaborate on running or self-hosting the service.

The base URL of the poster search service SHALL remain configurable through the
`POSTER_SOURCE_URL` environment variable, with the same default and behavior as
before, but SHALL NOT be presented to users as a setting: it SHALL NOT appear in
the documented configuration table or in any example deployment configuration.
Find Posters is a hosted service users are not expected to repoint, so offering
the variable as a knob invites configuration that is not supported.

#### Scenario: README names the service
- **WHEN** a reader reviews the README's description of Find Posters
- **THEN** tvtime.dev is named as the service the search runs against

#### Scenario: No implementation detail is published
- **WHEN** the documentation describes the poster search service
- **THEN** it states only what the service provides, not how it is called or
  how it produces its results

#### Scenario: No self-hosting guidance
- **WHEN** the documentation describes the poster search service
- **THEN** it does not invite the reader to run their own instance or explain
  how to point Marquee at one

#### Scenario: The service URL is not offered as a setting
- **WHEN** a reader reviews the documented configuration table and the example
  deployment configuration
- **THEN** `POSTER_SOURCE_URL` is not listed among them

#### Scenario: The service URL still works when set
- **WHEN** `POSTER_SOURCE_URL` is set in the environment
- **THEN** poster searches are directed at that base URL, exactly as before, and
  when it is unset the default hosted service is used

