# Architecture (components)

```mermaid
flowchart LR
  visitor([Visitor's phone]) -->|HTTPS| web[Apache / LiteSpeed / nginx]
  admin([Leader's browser]) -->|HTTPS, hidden admin path| web
  web -->|only public/ is served| fc[public/index.php<br/>front controller]
  web --> setup[public/setup.php<br/>installer, locks itself]
  fc --> router[Router<br/>app/routes.php]
  router --> pub[PublicController]
  router --> adm[Admin controllers<br/>Auth, Program, People, Qr, User, Settings]
  pub --> domain[Domain<br/>Programs, Announcements, Missionaries,<br/>Leadership, Hymns, Backgrounds, Archive]
  adm --> auth[Auth, Roles, Totp, Session, Csrf]
  adm --> domain
  domain --> db[(MariaDB / MySQL)]
  auth --> db
  domain --> files[(storage/<br/>uploads, backgrounds, archive, cache)]
  pub --> pdf[Export: ProgramPdf<br/>Dompdf 3.1.6]
  adm --> qr[Export: QrCode + QrLayouts]
  pdf --> view[Templates<br/>partials/sheet.php shared by web and PDF]
  pub --> view
  adm --> mail[Mailer<br/>PHP mail or SMTP]
```
