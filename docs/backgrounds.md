# Background images

The release includes seven background paintings in `public/assets/backgrounds/`. Each has a landscape
version for computer screens (`NAME.jpg`, 1536 × 1024) and a portrait version (`NAME-print.jpg`,
1700 × 2200, letter shape) for PDFs, the on-screen program page, QR printouts and phones.

| Name | Scene |
|---|---|
| temple-sunrise | Temple at sunrise |
| temple-spire-evening | Temple spire in the evening |
| mountain-dawn | Mountains and wildflowers at dawn |
| scriptures-light | Open scriptures on a desk |
| olive-branch | Olive branches |
| wheat-sunset | Wheat field at sunset |
| meetinghouse-spring | Meetinghouse in spring |

The paintings were supplied by the project owner. No image from a Church website, and no Church logo, is included.

## Using your own

**Easiest:** Settings → Backgrounds → *Add your own*. Upload a JPEG or PNG (landscape works best).
The site crops it to the screen and print sizes, removes all hidden information, and stores it in
`storage/backgrounds/`. Turn off any built-in ones you don't want.

Only upload images you took yourself or have permission to use. Images from Church websites are
generally restricted to personal, non-commercial use and should not be uploaded to a site like this.

**Replacing a built-in file:** put a JPEG with the same name and size in `public/assets/backgrounds/`
(for example `mountain-dawn.jpg` and `mountain-dawn-print.jpg`), then delete the files that start with
`wash-` in `storage/cache/` so printed programs pick up the new image.
