# Program lifecycle and visibility

```mermaid
stateDiagram-v2
  [*] --> Draft: create (standard layout or copy)
  Draft --> Review: Program Helper "Ready for review"
  Review --> Draft: back to draft
  Draft --> Published: Bishopric+ "Publish"
  Review --> Published: Bishopric+ "Publish"
  Published --> Draft: Bishopric+ "Unpublish"
  Published --> Scheduled: before Monday of its week
  state Published {
    Scheduled --> Public: 12:00 a.m. Monday (site time zone)
    Public --> Past: day after the meeting
  }
  Draft --> [*]: delete (Bishopric+)
```

What visitors see:

```mermaid
flowchart TD
  A[Visitor opens home page] --> B{Any public program dated today or later?}
  B -- yes --> C[Countdown, then open the earliest one]
  B -- no --> D{Any past public program?}
  D -- yes --> E[Countdown, then open the newest past one]
  D -- no --> F[No programs available yet]
  C --> G[Program page: printed-looking sheet + Download PDF]
  E --> G
  G --> H[PDF generated fresh from the latest data]
```
