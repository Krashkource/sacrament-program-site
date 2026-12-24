# Sign-in with required two-step verification

```mermaid
sequenceDiagram
  actor U as User
  participant A as AuthController
  participant Auth
  participant DB
  U->>A: POST /{admin}/login (email, password, CSRF)
  A->>Auth: attemptPassword()
  Auth->>DB: count recent failures (email, IP)
  alt throttled
    Auth-->>A: throttled
    A-->>U: "Too many attempts, wait 15 minutes"
  else wrong email or password
    Auth->>DB: record failure
    A-->>U: generic "That sign-in did not work"
  else correct
    Auth->>Auth: regenerate session, mark pending (10 min)
    alt MFA not set up yet
      A-->>U: /mfa-setup (choose app or email)
      U->>A: confirm first code
      A->>DB: save method (TOTP secret encrypted)
      A->>Auth: newRecoveryCodes() → shown once
    else MFA set up
      opt email method
        A->>U: email 6-digit code
      end
      U->>A: POST /verify (code or recovery code)
      A->>Auth: verifyTotp / verifyEmailCode / useRecoveryCode
    end
    A->>Auth: completeLogin() (new session id)
    opt temporary password
      A-->>U: must choose a new password first
    end
    A-->>U: dashboard
  end
```
