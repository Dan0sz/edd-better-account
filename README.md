## Better Account for Easy Digital Downloads

Adds tabs to your account pages (Profile, Orders, License Keys, Subscriptions, etc.), so customers can easily switch
between them. You manage the tabs as a regular WordPress menu.

![An account page with tabs, a notice about a similar account and license keys with a copy button](.github/screenshots/overview.png)

### How to use

1. Go to **Appearance > Menus** and create a menu with your account pages, e.g. Account (your profile), Orders, Files,
   License Keys, Subscriptions, and a **Custom Link** to `/wp-login.php?action=logout` for logging out.
2. Assign the menu to the **Account Tabs** location.

That's it. Logged-in customers now see the tabs on:

- every page in the menu, including the views on that page (e.g. **Manage Sites** on License Keys, or **View
  Transactions** and **Update Payment Method** on Subscriptions),
- subpages of a page in the menu (they belong to the tab of their parent),
- EDD Recurring's **Update Payment Method** page (`/subscription/update/…`), with the tab of the page that holds the
  `[edd_subscriptions]` shortcode or Subscriptions block marked as current.

Only top level menu items are shown. Logged out visitors don't see the tabs.

<img src=".github/screenshots/tabs.png" width="240" alt="The tabs">

Logged out visitors who open an account page (e.g. Orders or License Keys, which show nothing to them) are sent to the
login page: EDD's **Login Page** (Settings > General > Pages), or else the first tab (e.g. your profile page, which
shows a login form to logged out visitors). After logging in, they're sent back to the page they opened. The Delete
Account page still shows that an account was deleted.

On the login page, logged out visitors see the login form on a card, with the tabs they can open after logging in next
to it (except on smaller screens). The page's other content (e.g. an introduction to the profile page) is hidden from them. If they were sent there
from another account page, a notice tells them why, e.g. "Log in to view **Your Orders**." This works with EDD's login
form and Login block.

On smaller screens, the current tab becomes a button that opens the other tabs.

License key fields (EDD Software Licensing) get a button to copy the license key.

<img src=".github/screenshots/copy-license-key.png" width="420" alt="A license key field with a copy button">

Customers who also have another account with the same email domain (e.g. `john@company.com` and `sales@company.com`)
see a notice above the content of each tab, with a hint for the other account (e.g. `joh***doe@company.com`),
and a link that logs them out and takes them to the login page (EDD's Login Page, or else the first tab, e.g. the
profile page, which shows a login form to logged out visitors). Only other accounts with orders that can log in are shown, at most 3. Email
providers anyone can sign up with (Gmail, Outlook, etc.) are skipped.

![A notice about a similar account, with a link to log into the other account](.github/screenshots/similar-account.png)

When a customer tries to download a file (e.g. from Your Files) of a purchase whose license key expired, EDD Software
Licensing refuses it with "Renew your license key and you will be allowed to download your files again." **Renew your
license key** now links to the license's renewal URL, which puts the renewal in the cart and opens the checkout.

Invoices (EDD Pro) show the customer's VAT number once. The invoice has two VAT number fields: **Tax/VAT**, which
customers can fill in themselves for the invoice, and **VAT Details**, the VAT number from the checkout (the one that's
validated and decides the reverse charge). If both hold the same number, the **Tax/VAT** line is hidden. Spaces, dots,
case and the country prefix are ignored when comparing, so `de 123.456.789` and `DE123456789` are the same number.

On smaller screens, each row of a table (e.g. Orders, Subscriptions or Manage Sites) becomes a card, with the column's
name next to each value.

### Tips

- Add the CSS class `is-danger` to a menu item (enable **CSS Classes** under **Screen Options** in Appearance > Menus)
  to show it in red, with a divider above it. E.g. for a page with the
  [Delete Account](https://github.com/Dan0sz/edd-delete-account) block.
- A logout link (`?action=logout`) gets a proper logout URL, so customers don't have to confirm they want to log out.
- The tabs take up a column next to the content, so give your account pages a normal (not narrow) content width.

### Styling

The tabs use your theme's fonts. Colors are custom properties you can override in your theme:

```css
.eba {
    --eba-accent: #2271b1; /* Defaults to Kadence's first palette color, if available. */
    --eba-accent-background: color-mix(in srgb, var(--eba-accent) 10%, #fff);
    --eba-danger: #b91c1c;
    --eba-divider: #e5e7eb;
    --eba-background: #fff;
    --eba-shadow: 0 10px 25px -5px rgb(0 0 0 / .08), 0 0 0 1px rgb(0 0 0 / .04);
    --eba-sticky-top: 2rem;
}
```

The same custom properties work on `.eba-login`, the login page. The `<body>` gets the class `has-account-tabs` on pages
with tabs, and `has-account-login` on the login page.

### Filters

- `edd_better_account_login_url` — where customers log in (see above). A URL on another host must also be allowed with
  WordPress' `allowed_redirect_hosts` filter.
- `edd_better_account_redirect_to_login` — whether to send logged out visitors on an account page to the login page
  (`$redirect`, `$page_id`).
- `edd_better_account_login_hide_content` — whether to hide the login page's other content from logged out visitors
  (`$hide`, `$page_id`).
- `edd_better_account_subscriptions_tab` — the tab to mark as current on EDD Recurring's Update Payment Method page.
- `edd_better_account_public_email_domains` — email domains (e.g. `gmail.com`) for which no other accounts are looked
  up, because anyone can sign up with them.
- `edd_better_account_other_account_login_url` — where customers are sent after logging out to log into their other
  account. A URL on another host must also be allowed with WordPress' `allowed_redirect_hosts` filter.
