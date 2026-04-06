# WP Facebook CAPI - Custom Server-Side Conversion API for WordPress

Custom implementation of **Facebook Conversion API** (server-side) for WordPress. Tracks conversions server-side so they work even when the user has **AdBlock enabled** or blocks tracking scripts.

This is not a plugin - it's a theme integration designed to be included in your WordPress custom theme.

## What it does

Standard Facebook Pixel tracking fails when users block JavaScript tracking scripts (AdBlock, Privacy Badger, etc.). This implementation sends conversion events **directly from the server** to Facebook's API, bypassing client-side blockers entirely.

The system uses a **dual-tracking approach**:
1. **Client-side** Facebook Pixel fires normally for users without blockers
2. **Server-side** CAPI sends the same event to Facebook via PHP, ensuring it's always recorded
3. Facebook **deduplicates** matching events using `event_id`

## Tracked Events

| Event | File | Trigger |
|---|---|---|
| **PageView** | `FacebookCapiPageView.php` | Every page load (via REST API callback) |
| **ViewContent** | `FacebookCapiViewContent.php` | Product/content page view |
| **Contact** | `FacebookCapiContact.php` | Click on `mailto:` or `tel:` link |
| **ClickEmailLink** | `FacebookCapiClickEmailLink.php` | Click on `mailto:` link (custom event) |
| **ClickPhoneLink** | `FacebookCapiClickPhoneLink.php` | Click on `tel:` link (custom event) |
| **Lead** | `FacebookCapiLead.php` | Form submission (lead generation) |
| **CompleteRegistration** | `FacebookCapiCompleteRegistration.php` | Registration/signup completion |
| **SignUpToCourse** | `FacebookCapiSignUpToCourse.php` | Course enrollment (custom event) |
| **Search** | `FacebookCapiSearch.php` | Site search |

## Architecture

```
facebookCapiMain.php          # Bootstrap - loads all event classes
FacebookCapiSettings.php      # Configuration (tokens, pixel ID, test mode)
FacebookCapiTemplate.php      # Base template for server-side events
FacebookCapiREST.php          # WP REST API endpoints for async events
FacebookCapiPageView.php      # PageView with nonce verification + cookie-based fbclid
model/User.php                # User data model with encrypted cookie storage
```

**Key design decisions:**
- Uses WordPress REST API (`/wp-json/fb/v1/`) for async event tracking
- Nonce verification on REST endpoints to prevent CSRF
- Domain validation on referer headers
- User data (email, name, phone) stored in AES-128-CTR encrypted cookies
- External ID generated per user session for cross-event deduplication
- Cookie-based `fbclid` capture for click attribution

## Setup

### 1. Get Facebook credentials

- Go to [Facebook Events Manager](https://business.facebook.com/events_manager)
- Create or select your Pixel
- Go to Settings > Generate Access Token
- Note your Pixel ID

### 2. Configure

Edit `FacebookCapiSettings.php`:

```php
public static function getAccessToken(){
    return 'YOUR_ACCESS_TOKEN_HERE';  // From Events Manager
}
public static function getPixelId(){
    return 'YOUR_PIXEL_ID_HERE';      // Your Facebook Pixel ID
}
public static function getTestKey(){
    return 'YOUR_TEST_CODE';          // Test Event Code (for debugging)
}
public static function isTestingOn(){
    return true;                      // Set to false in production
}
```

### 3. Install in WordPress theme

Place the folder in your theme directory under `/integration/facebook/` and include the main file:

```php
// In your theme's functions.php
require_once get_template_directory() . '/integration/facebook/facebookCapiMain.php';
```

### 4. Dependencies

This uses the [Facebook Business SDK for PHP](https://github.com/facebook/php-business-sdk). Install via Composer:

```bash
composer require facebook/php-business-sdk
```

Or use the autoloader from the official Facebook Pixel WordPress plugin (`official-facebook-pixel`).

## How the dual-tracking works (PageView example)

1. Page loads -> `FacebookCapiPageView::renderPixelCode()` outputs the Facebook Pixel `<script>` tag
2. Client JS fires `fbq('track', 'PageView')` with a unique `event_id`
3. Client JS also sends a `fetch()` POST to `/wp-json/fb/v1/pageView/` with the same `event_id`
4. Server receives the REST request, validates nonce + referer domain
5. Server sends the event to Facebook CAPI via PHP SDK
6. Facebook receives both events, deduplicates by `event_id`, counts as 1 conversion

## Security

- REST endpoints validate WordPress nonces
- Referer domain validation (configure the regex in `FacebookCapiPageView.php` and `FacebookCapiREST.php`)
- User data encrypted with AES-128-CTR before storing in cookies
- No credentials stored in code (configure in `FacebookCapiSettings.php`)

## Note

This was built for a real production WordPress site. The code works and has been tracking conversions in production. It's shared here as a reference implementation - adapt it to your needs.

## Tech

PHP, WordPress REST API, Facebook Business SDK, Facebook Conversion API, AES-128-CTR encryption

## License

MIT
