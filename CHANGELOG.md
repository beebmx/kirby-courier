# Changelog

All notable changes to `Courier` will be documented in this file.

## 2.2.0 - 2026-11-28

- Added the preview of the test email to the Panel area: it shows the email as it would be received, with its sender and subject, in its HTML and text versions, without sending it. The type of email and the preview are now in the header of the area, next to the title, and the test email is sent with the `Send email` button next to the address.
- Added the reason of the failure to the test email of the Panel area, like the error of the SMTP server or a missing API key, instead of a generic message.
- Changed the email settings of the Panel area: they show the provider that really sends the emails and only its own settings, `mail()` (the sendmail path), `SMTP` (host, port, security, authentication and credentials), or `Mailgun` (domain, endpoint and API key) and `Resend` (API key) of [kirby-email-plus](https://github.com/beebmx/kirby-email-plus), from its own `type` option or the transport type. The SMTP settings show the values Kirby really uses (`ssl` when the security is not set, the security and port detected when it's `true`, port `25` without a port) instead of `null` and `n/a`, and the authentication is a check or a cross. Passwords and API keys are only shown as configured or missing, and missing required values, a security that can't be detected from the port and a provider of kirby-email-plus without the plugin installed are warnings.
- Added warnings to the Courier settings of the Panel area for the senders that would fail or end up as spam: the example `hello@example.com` address, invalid addresses, and addresses that are not on the domain of the provider (the Mailgun domain, or the SMTP username when it's an email address). The settings show the logo, the from name and address and the new `Login codes from`, the sender of the code emails.
- Added the `Courier challenge` row to the Courier settings of the Panel area: a check when the `courier` challenge is enabled in the `auth.challenges` option, with how long the codes are valid (`auth.challenge.timeout`), and a warning when it's not enabled (Kirby sends the codes as a plain email, unlike the preview) or when it's enabled next to the `email` challenge (the login view offers the code twice).
- The warnings are relaxed with a local SMTP server (`localhost`, `127.0.0.1`, `::1`, or a `.test`, `.local` or `.ddev.site` host, like the ones of Herd, Mailpit or DDEV) or a site in local development, both detected like Kirby does it: missing credentials, no authentication and the domain of the senders are not warnings there.
- Changed the sender of the login and password reset code emails of the `courier` challenge: they are sent from the `beebmx.courier.from` address and name, like the other Courier emails, instead of `noreply@` the domain of the site and the site title. The `auth.challenge.email.from` and `auth.challenge.email.fromName` options of Kirby still set their own sender. Sites without the `beebmx.courier.from` option send them from the example `hello@example.com` address, and the Panel area warns about it.
- Changed the separator of the `code` snippet and component to `16px`, so the groups of the code are easier to read.
- Fixed the border of the characters of the `code` snippet and component, that could be missing on one of them: the characters were rendered in a single line of HTML longer than the 998 characters allowed in an email, and the mail transport broke it in the middle of a `style` attribute. Every character now ends its own line inside an empty comment, which keeps the code together when it's copied.
- Fixed the README options table: the type and default of `beebmx.courier.from.address` and `beebmx.courier.from.name`, and the description of the `panel` options.

## 2.1.0 - 2026-11-28

- Added the preheader, the preview text that inboxes show after the subject: set it with the `preheader()` method of the `Mail` and `Notification` messages, or with the `preheader` slot of the `message` snippet and component. It's hidden in the email body and left out of the text version. Custom templates should pass the `preheader` variable to the `message` snippet (`'preheader' => $preheader ?? null`) or component (`:preheader="$preheader ?? null"`), as the default templates and the `make:mail` stubs do.
- Added the `image` snippet and component. Its `src` can be a URL, a file from the Panel (or a field with a file), an asset or a resized or cropped version of them. Without a `width` the image is fluid (100% of the content, files and assets up to their own width); with a `width` it keeps that width in pixels, and files and assets are resized to twice that width. Files use their `alt` field. It can be linked with `url`, aligned with `align` and its content is the caption. The text version shows the alternative text, the URL of the link and the caption. Custom themes can add the `.image`, `.image-content` and `.image-caption` styles.
- Added the `details` snippet and component, a list of labels and values for orders, receipts or bookings. Its `items` can be an array of labels and values, a list of pairs or a structure field with `label` and `value` fields; `total` highlights the last row and its content is the title. The labels and values are escaped and keep their markdown. The text version aligns the values after the labels (`Order:  #1234`). Custom themes can add the `.details`, `.details-title`, `.details-label`, `.details-value` and `.details-total` styles.
- Added the `divider` snippet and component, a horizontal line with an optional label in the middle (`--- or ---`) and a `space` option for the space around it (`24` pixels by default). The line is a cell with a background color, so it works in Outlook; custom themes can change it with `.divider-line` and style the label with `.divider-label`.
- Added the `image()`, `details()` and `divider()` methods to the `Notification` message, shown where they are added between the lines (before or after the action), with the same options as their snippets, and `imageIf()` and `detailsIf()` to add them only when a condition is true, like `lineIf()`. Their caption, title and label are escaped like the lines. They are stored in `$introLines` and `$outroLines` as `Beebmx\KirbyCourier\Notification\Element` objects, next to the lines, and rendered by the new `element` snippet and component.
- Added the `beebmx.courier.url` option and the `Beebmx\KirbyCourier\Url` class: the URLs of files and assets (images and logo), the default logo and the link of the header are always absolute, because email clients don't show relative URLs. Kirby only knows the domain of the site from its `url` option or the current request, so emails sent from the CLI, a queue or a cron job use the `beebmx.courier.url` option as the base (the subfolder of the site is kept once). URL strings are used as they are.
- Added support for the Kirby 6 `webauthn` and `totp` challenges next to the `courier` challenge. They don't send emails; the code to enable the email two-factor authentication in the user security settings is now sent with a Courier notification when the `courier` challenge is enabled, instead of a plain email.
- Added the type of email to the test email of the Panel area: a sample of the Courier emails (now with a preheader, details, a button and a divider), or the login code (also used for the two-factor authentication) and password reset code emails of the `courier` challenge, sent with a sample code that can't be used to log in.
- Added translations for the email settings of the Panel area (host, port, security, authentication and username).
- Added `Markdown::escape()`, which escapes the HTML tags of a value rendered as markdown, and `Text::line()`, which returns HTML as plain text in a single line.
- Changed the `code` snippet and component to a 2FA style: every character of the code is rendered in its own rounded box, and a space adds a separator between groups (`123 456`). The characters stay together when the code is selected and copied (`123456`). The code is handled as plain text, and the text version shows it as it is. Custom themes should replace the `.code-item` styles with `.code-character` and `.code-separator`.
- Improved the text version of the emails: links keep their URL (`our site (https://example.com)`), lists keep their bullets and numbers, table columns are aligned under a heading line, definition lists (`<dl>`) are aligned after their terms, panels are quoted with `>`, the subcopy is separated with `---` and every paragraph and element is separated by an empty line. The text snippets and components output simple HTML that the new `Beebmx\KirbyCourier\Text` class converts.
- Reduced the size of the emails by about half: the default theme no longer inlines the font, `box-sizing` and `position` on every element (`body *`). The font is set on `body` and `.wrapper` and inherited, the layout sets it on the cells for Outlook on Windows (which doesn't inherit it) in a conditional style that isn't inlined, `box-sizing` is only kept on `.button` and `.code-character`, and the `-premailer-*` properties were removed (they are only read by Premailer, and the HTML attributes already set them). Custom themes created with `courier:theme` keep the old `body *` rule: replace it with the new `body, .wrapper` rule of `themes/default.css` to get smaller emails.
- Made the button work in Outlook on Windows, which ignores the padding and borders of links: the cell around the link has the color (`.button-cell-{color}`) and the padding for Outlook (`mso-padding-alt`), and the link uses padding instead of borders of its own color. The other email clients render the same button. Custom themes created with `courier:theme` keep working as before; to get the Outlook buttons, replace their button styles with the new ones of `themes/default.css`. The markup lost one of its nested tables.
- Moved the `Action` class of the notification button to the `Notification` namespace (`Beebmx\KirbyCourier\Notification\Action`), and made it a `readonly` class, like the new `Element`.
- The classes are no longer `final` (`Logo`), and their helpers are `protected`, so they can be extended.
- Documented that `'challenges' => 'courier'` replaces the Kirby 6 defaults and turns off the passkeys and authenticator app: use `['webauthn', 'totp', 'courier']`.
- Requires the `dom`, `libxml` and `mbstring` PHP extensions, which Kirby already requires.
- Fixed the links of the `greeting`, `line` and `salutation` of the `Notification` message: the `&` of their URLs was escaped twice (`?a=1&amp;amp;b=2`), which broke them. HTML is still shown as text.
- Fixed the markdown of the button label (`View **order**`) showing as is in the HTML version, while the text version rendered it.
- Fixed the button not taking the full width on small screens, as the `.button` media query intended: the table around it now takes the full width too (`.button-table`).
- Fixed the `align` of the button accepting any value; it falls back to `center`, as the `image` does.
- Fixed the `width` attribute of the email body and footer (`570`), which didn't match their CSS width (`620px`) and made Outlook show a narrower email.
- Fixed the text version of the header showing an empty name (`: https://…`) when a logo was set; it now shows the logo alternative text.
- Fixed the text version of the button splitting its label and URL in two lines with the snippets.
- Fixed the `message` snippet showing an empty header and footer name when the site has no title; it falls back to `Courier`, as the Blade component does.
- Fixed the duplicated email button in the user security settings when the `courier` and `email` challenges are enabled together.
- Fixed the Spanish `login` challenge texts, which talked about a password reset code, and the German `password-reset` challenge texts, which talked about a login code.

## 2.0.1 - 2026-11-26

- Fixed the README badges, now served by GitHub and Packagist instead of shields.io.
- Removed Kirby 3 from the compatibility table, it was never supported.

## 2.0.0 - 2026-11-26

- Added support for Kirby 6. Kirby 4 and 5 sites should keep using `1.x`.
- Requires PHP `^8.4` (tested on 8.4, 8.5 and 8.6) and `tijsverkoyen/css-to-inline-styles` `^2.4` (older versions trigger PHP 8.4/8.5 deprecations).
- Migrated the Panel area to Vue 3, built with `kirbyup` 4.
- Migrated the `courier` auth challenge to the new `Kirby\Auth\Challenge\EmailChallenge` class.
- Added optional support for `beebmx/kirby-blade` `^7.0`, loaded only when it's installed, with Blade versions of the default templates and the anonymous `courier::` components.
- Declared the Kirby compatibility in `composer.json` (`extra.kirby.compatible`) and added a compatibility table to the README.
- Fixed the text version of an email containing the HTML snippets when it was rendered after the HTML version.
- Fixed the `password-reset` challenge using the `login` texts from the `beebmx.courier.challenge.email.*` options.
- Fixed the test email failing when the `panel.slug` option was not set, and its message ignoring the send result.
- Removed the SMTP credentials from the Panel area props.
- Fixed the test email API route ignoring the `courier` area permissions and the `panel` option.
- Fixed a closure `logo` that returns a field crashing every message; the logo accepts a URL, an asset, a file or a files field.
- Escaped the `Notification` values (greeting, lines, code, action and salutation) and the snippet attributes in the PHP templates, like the Blade templates. HTML in these values is now shown as text.
- Fixed the subcopy link of the Blade notification double-encoding URLs with query strings.
- Upgraded to Pest 5 and Kirby CLI 2.
- Updated the GitHub workflow: newest actions, PHP 8.4–8.6 with lowest and stable dependencies, plus code style, Blade (with `beebmx/kirby-blade` installed only for that job) and Panel build jobs.

## 1.5.0 - 2025-11-11

- Added support for plain text messages.

## 1.4.4 - 2025-11-10

- Added more options for panel area logo image.

## 1.4.3 - 2025-11-10

- Fixed an issue with panel logo image.

## 1.4.2 - 2025-11-05

- Display a correct image path in the test email panel.

## 1.4.1 - 2025-11-05

- Fixed an issue wit a SendTestEmail action.

## 1.4.0 - 2025-11-05

- Added a new panel `Area` to send test messages.

## 1.3.0 - 2025-11-03

- Dropped support for php@8.2
- Upgrade to Pest@4.x

## 1.2.0 - 2025-08-20

- Update plugin prefix to `beebmx.courier`

## 1.1.0 - 2025-07-30

- Added new challenge `courier`
- Added challenge `courier` support for `login`
- Added challenge `courier` support for `password-reset`

## 1.0.5 - 2025-05-13

- Fixed an issue with empty logo on the message template
- Fixed an issue with the logo in stubs

## 1.0.4 - 2025-04-14

- Added new code block template
- Added support for Kirby@5.x
- Upgrade testing to pest@3.x

## 1.0.3 - 2024-10-08

- Fixed an error when setting an attachment with strings

## 1.0.2 - 2024-10-08

- Only set the default form recipient if none was set

## 1.0.1 - 2024-10-08

- Fixed an error setting a from recipient

## 1.0.0 - 2024-08-07

- Initial release
