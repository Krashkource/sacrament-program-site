# Data model

```mermaid
erDiagram
  users ||--o{ recovery_codes : has
  users ||--o{ email_codes : has
  users ||--o{ sessions : has
  users ||--o{ audit_log : writes
  programs ||--|{ program_items : contains
  programs ||--o{ announcements : has
  callings ||--o{ leaders : "filled by"
  users {
    int id PK
    string name
    string email UK
    string password_hash
    int level "4 Owner, 3 Admin, 2 Bishopric, 1 Helper"
    bool active
    bool must_change_password
    string mfa_method "totp or email"
    string mfa_secret "encrypted"
    int totp_last_step
  }
  programs {
    int id PK
    date meeting_date UK
    string type "regular or fast"
    string status "draft, review, published"
    string heading_ward
    string heading_church
    string presiding
    string conducting
    string announce_placement "newpage or bottom"
    string background
  }
  program_items {
    int id PK
    int program_id FK
    int position
    string type "hymn, prayer, speaker, music, recitation, testimonies, business, sacrament, custom, center"
    string label
    string value
    string book "1985 or hfhc"
    int number
    string extra
  }
  announcements {
    int id PK
    int program_id FK
    int position
    string title
    text body_html "sanitized"
    string photo "random file name"
    date show_until
  }
  missionaries {
    int id PK
    string name
    string mission
    date departure_date
    date return_date
    string email
  }
  callings {
    int id PK
    string unit "ward or stake"
    string group_name
    string name
    string branch_name
  }
  leaders {
    int id PK
    int calling_id FK
    string custom_title
    string name
  }
  hymns { int id PK
    string book
    int number
    string title }
  settings { string name PK
    text value }
  backgrounds { int id PK
    string name UK
    string source "builtin, upload"
    bool enabled }
  archive_pdfs { int id PK
    date meeting_date
    string file }
  install_record { int id PK
    datetime accepted_at
    string agreement_hash
    string owner_name }
```
