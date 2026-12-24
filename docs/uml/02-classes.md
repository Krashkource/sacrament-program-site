# Main classes

```mermaid
classDiagram
  direction LR
  class Router { +get(path, handler) +post(path, handler) +dispatch(Request) bool }
  class Request { +method +path +query +post +files +str() +int() +ip() +isHttps() }
  class Response { +securityHeaders() +redirect() +json() +file() +notFound() +forbidden() }
  class Controller { #page() #admin() #requireUser(req, permission) #back() }
  class Auth { +user() +can(permission) +attemptPassword() +verifyTotp() +sendEmailCode() +verifyEmailCode() +newRecoveryCodes() +useRecoveryCode() }
  class Roles { OWNER=4 ADMIN=3 BISHOPRIC=2 HELPER=1 +allows(level, perm) +canManage(actor, target) }
  class Totp { +newSecret() +code() +verify() +uri() }
  class Programs { +create() +saveItems() +update() +setStatus() +isPublic() +current() +listForPublic() +pdfName() }
  class Announcements { +create() +update() +attachPhoto() +shownOn(program) +copyAll() }
  class HtmlSanitizer { +clean(html) }
  class Images { +load(upload) +fit() +cover() +save() }
  class Missionaries { +serving(today) +saveAll() +importCsv() }
  class Leadership { +grouped() +saveAll() +importCallings() }
  class ProgramPdf { +render(program) +htmlToPdf(html) }
  class QrCode { +encode(text, level) +svg() +png() +matrix() }
  class QrLayouts { +pdf(kind, url) +png(kind, url) }
  class Installer { +serverChecks() +protectionChecks() +testDatabase() +install() }
  class Versions { +checkPhp() +checkDatabase() }
  Controller <|-- PublicController
  Controller <|-- ProgramController
  Controller <|-- AuthController
  Controller <|-- PeopleController
  Controller <|-- UserController
  Controller <|-- SettingsController
  Controller <|-- QrController
  Router --> Controller
  Controller --> Auth
  Auth --> Totp
  Auth --> Roles
  ProgramController --> Programs
  ProgramController --> Announcements
  Announcements --> HtmlSanitizer
  Announcements --> Images
  PublicController --> ProgramPdf
  ProgramPdf --> Programs
  QrController --> QrLayouts
  QrLayouts --> QrCode
  PeopleController --> Missionaries
  PeopleController --> Leadership
  Installer --> Versions
```
