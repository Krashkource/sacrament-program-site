# Deployment and request filtering

```mermaid
flowchart TD
  R[Request] --> H{Hidden file? .htaccess, .git ...}
  H -- yes --> X403[403]
  H -- no --> P{Under public/assets and file exists?}
  P -- yes --> S[Serve static file<br/>scripts never run there]
  P -- no --> Q{setup.php?}
  Q -- yes --> L{installed.lock exists?}
  L -- yes --> N404[404]
  L -- no --> I[Installer]
  Q -- no --> F[index.php front controller]
  F --> M{Route matches?}
  M -- no --> N404b[Normal 404 page]
  M -- yes, admin path --> AU{Signed in with MFA and allowed?}
  AU -- no --> SI[Sign-in form / 403]
  AU -- yes --> AD[Admin page, noindex, no-store]
  M -- yes, public --> PB[Public page]
```

Private folders (`app`, `config`, `storage`, `lib`, `docs`, `tests`, `tools`) each contain a
"deny all" `.htaccess`, and the root `.htaccess` rewrites every request into `public/`.
