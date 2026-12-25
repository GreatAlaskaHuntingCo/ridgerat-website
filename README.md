# RidgeRat website (ridgerat.com)

The public website for the RidgeRat app: what the app does, who makes it, a
waitlist, a contact form, the privacy policy and the affiliate disclosure that
affiliate programs look for when they review a site.

Plain HTML and CSS with a few lines of JavaScript. No build step: the files in
`site/` are uploaded to InMotion as they are.

## Pages

| Page | Address | File |
|---|---|---|
| Home | `/` | `site/index.html` |
| Features | `/features/` | `site/features/index.html` |
| About | `/about/` | `site/about/index.html` |
| Contact | `/contact/` | `site/contact/index.html` |
| Privacy policy | `/privacy/` | `site/privacy/index.html` |
| Affiliate disclosure | `/affiliate-disclosure/` | `site/affiliate-disclosure/index.html` |
| Not found | any wrong address | `site/404.html` |

The header and footer are written out in every page. Change one, change all 7.

Other files: `assets/css/style.css` (all styling; colors at the top match the
app's own), `assets/js/main.js` (phone menu and forms), `assets/fonts/`
(Archivo and Inter, kept on our own hosting so no visitor data goes to Google),
`assets/img/`, `.htaccess` (redirects, caching, search engine block), `robots.txt`.

## Main domain

`ridgerat.com` is the main address. `ridgerat.app` (and both `www.` versions)
send visitors to it with a permanent redirect, set in `site/.htaccess`. In
cPanel, ridgerat.app is added as an **Alias** of ridgerat.com so both reach the
same folder.

## Forms (no outside services)

- **Contact** (`contact/send.php`): emails each message to `hello@ridgerat.com`
  from `website@ridgerat.com`, with the visitor's email as Reply-To.
- **Waitlist** (`signup.php`): adds the email to `private/waitlist.php` and
  emails a short note to `hello@ridgerat.com`. The `private/` folder can't be
  opened from a browser, and the list file starts with a line that stops PHP,
  so it shows nothing even if that lock failed. Download it from cPanel's File
  Manager when it's time to email the list. Deploys never touch it.

Spam checks on both: a hidden field people never see, a minimum time on the
page, and at most 5 tries per visitor per hour.

The addresses are set at the top of each PHP file. `hello@ridgerat.com` must
exist in cPanel (a mailbox or a forwarder) before the forms are switched on.

After changing `main.js` or `style.css`, raise the `?v=` number on their lines
in all 7 pages so browsers load the new copy.

## Placeholders until brand identity v1

The green ridge mark, the wordmark, the fonts and the share picture
(`og-image.jpg`) are stand-ins. Swap them when the logo is done. The photo is
the sheep camp photo from the Great Alaska Hunting Company site. The phone on
the home page is drawn in HTML; it can be replaced with real app screenshots.

## Search engines

For now the site is kept out of search results on purpose: every page has
`<meta name="robots" content="noindex, nofollow">` and `.htaccess` sends the
same as an `X-Robots-Tag` header. People with the address (like affiliate
reviewers) can still open every page. `robots.txt` doesn't block crawling,
because a blocked page can't be told "noindex" and may still be listed.

To let search engines in later: delete the KEEP OUT OF SEARCH RESULTS block in
`site/.htaccess`, delete the `<meta name="robots">` line in all 7 pages, and
add a `sitemap.xml` back.

## Deploying

Two GitHub Actions in `.github/workflows/` copy `site/` to InMotion over FTPS:

- `deploy-staging.yml`: every push to `main` goes to `staging.ridgerat.com`.
- `deploy-live.yml`: only when started by hand, to `ridgerat.com`.

Secrets the repo needs (Settings > Secrets and variables > Actions):
`FTP_SERVER`, `STAGING_FTP_USERNAME`, `STAGING_FTP_PASSWORD`,
`LIVE_FTP_USERNAME`, `LIVE_FTP_PASSWORD`. Each FTP account is limited to its own
folder in cPanel.

**GitHub minutes:** these run on GitHub's own machines, which is free because
this repo is public. If the repo is ever made private, each deploy uses about
1 minute of the org's Actions minutes. Until the FTP secrets are added, the
staging deploy skips the upload and passes.
