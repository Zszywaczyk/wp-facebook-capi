# WP Facebook CAPI — Custom Dual-Tracking for WordPress

Custom implementation of **Facebook Conversion API** (server-side) for WordPress. Uses a **dual-tracking approach**: both the standard client-side Pixel and server-side CAPI fire the same events with matching `event_id`. Facebook deduplicates them — if AdBlock kills the client-side Pixel, the server-side CAPI still delivers.

This is not a plugin — it's a theme integration designed to be included in your WordPress custom theme.

## The Problem

Standard Facebook Pixel tracking fails when users have AdBlock, uBlock Origin, or Privacy Badger. For sites running Facebook Ads, this means lost conversion data and unreliable attribution.

## The Solution: Dual-Tracking

The implementation runs **both** tracking methods simultaneously:

1. **Client-side**: Standard Facebook Pixel fires `fbq('track', ...)` in the browser
2. **Server-side**: PHP sends the same event to Facebook CAPI via the Graph API
3. **Deduplication**: Both use the same `event_id` — Facebook counts it once

This gives maximum data coverage:
- **No AdBlock** → both fire, Facebook deduplicates, counts as 1
- **AdBlock active** → client Pixel blocked, but server CAPI still fires — no data lost
- **Server issue** → client Pixel still works for non-AdBlock users

The server-side tracking is the safety net that guarantees event delivery regardless of browser state.

## Tracked Events

9 events covering the full user journey:

| Event | File | Trigger | Type |
|---|---|---|---|
| **PageView** | `FacebookCapiPageView.php` | Every page load | Standard |
| **ViewContent** | `FacebookCapiViewContent.php` | Product/service page view | Standard |
| **Contact** | `FacebookCapiContact.php` | `mailto:` or `tel:` link click | Standard |
| **Lead** | `FacebookCapiLead.php` | Form submission | Standard |
| **CompleteRegistration** | `FacebookCapiCompleteRegistration.php` | Newsletter signup | Standard |
| **Search** | `FacebookCapiSearch.php` | Site search | Standard |
| **SignUpToCourse** | `FacebookCapiSignUpToCourse.php` | Course enrollment | Custom |
| **ClickEmailLink** | `FacebookCapiClickEmailLink.php` | `mailto:` link click | Custom |
| **ClickPhoneLink** | `FacebookCapiClickPhoneLink.php` | `tel:` link click | Custom |

**Note on event types**: Standard events (PageView, Lead, Contact, etc.) are recommended over custom events — Facebook's ML algorithms optimize ad delivery better with standard events. Custom events are used here only for granular internal analytics.

## Architecture

```
facebookCapiMain.php          # Bootstrap — loads all event classes
FacebookCapiSettings.php      # Configuration (tokens, pixel ID, test mode)
FacebookCapiTemplate.php      # Base template for server-side events
FacebookCapiREST.php          # WP REST API endpoints for async event delivery
FacebookCapiPageView.php      # PageView with nonce verification + cookie-based fbclid
model/User.php                # User data model with AES-128-CTR encrypted cookie storage
```

### REST API Endpoints

Each event type has its own WordPress REST API endpoint under `/wp-json/fb/v1/`:

| Endpoint | Purpose |
|---|---|
| `/fb/v1/pageView` | PageView event |
| `/fb/v1/user` | User data capture |
| `/fb/v1/viewContent` | ViewContent event |
| `/fb/v1/contact` | Contact event (phone/email click) |
| `/fb/v1/clickEmailLink` | Email link click |
| `/fb/v1/clickPhoneLink` | Phone link click |

### Key Design Decisions

- **WordPress REST API** (`/wp-json/fb/v1/`) for async event tracking — avoids blocking page load
- **Nonce verification** on REST endpoints to prevent CSRF
- **Domain validation** on referer and origin headers
- **AES-128-CTR encrypted cookies** — user data (email, name, phone) stored securely for subsequent page loads
- **External ID per session** — generated per user for cross-event deduplication
- **Cookie-based `fbclid` capture** — when a user clicks a Facebook ad, the `fbclid` URL parameter is captured and stored in a cookie for server-side attribution
- **User ID format**: `user.<random>.<timestamp>` — unique per visitor session

## How the Dual-Tracking Works (PageView example)

```
┌─── Browser ──────────────────────────────────────────────────┐
│                                                               │
│  1. Page loads → PHP renders <script> with Facebook Pixel     │
│     + unique event_id                                         │
│                                                               │
│  2. fbq('track', 'PageView', {event_id: '...'})             │
│     → sends to facebook.net (may be blocked by AdBlock)       │
│                                                               │
│  3. fetch('/wp-json/fb/v1/pageView/', {event_id: '...'})     │
│     → sends to YOUR server (usually not blocked)              │
│                                                               │
└───────────────────────────────────────────────────────────────┘
                            │
                            ▼
┌─── Server ───────────────────────────────────────────────────┐
│                                                               │
│  4. REST endpoint receives request                            │
│  5. Validates: nonce ✓, referer domain ✓, origin ✓           │
│  6. Collects user data (IP, UA, fbc/fbp cookies, hashed PII) │
│  7. Sends event to Facebook CAPI via PHP SDK                  │
│     with the SAME event_id                                    │
│                                                               │
└───────────────────────────────────────────────────────────────┘
                            │
                            ▼
┌─── Facebook ─────────────────────────────────────────────────┐
│                                                               │
│  8. Receives client Pixel event + server CAPI event           │
│  9. Matches by event_id → deduplicates → counts as 1         │
│                                                               │
│  If client event was blocked (AdBlock), server event alone    │
│  is counted. No data lost.                                    │
│                                                               │
└───────────────────────────────────────────────────────────────┘
```

## Security

| Layer | Implementation |
|---|---|
| **CSRF Protection** | WordPress nonce verification on every REST endpoint |
| **Domain Validation** | Regex-based referer and origin header checking (configure in `FacebookCapiREST.php`) |
| **Data Encryption** | User PII stored in AES-128-CTR encrypted cookies |
| **PII Hashing** | Email, phone, name hashed with SHA-256 before sending to Facebook (as Meta requires) |
| **No hardcoded credentials** | Tokens and Pixel ID configured in `FacebookCapiSettings.php` |

## Setup

### 1. Get Facebook credentials

- Go to [Facebook Events Manager](https://business.facebook.com/events_manager)
- Create or select your Pixel
- Go to Settings → Generate Access Token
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

### 4. Configure domain validation

Update the domain regex in `FacebookCapiREST.php` to match your site's domain.

### 5. Dependencies

This uses the [Facebook Business SDK for PHP](https://github.com/facebook/php-business-sdk). Install via Composer:

```bash
composer require facebook/php-business-sdk
```

Or use the autoloader from the official Facebook Pixel WordPress plugin (`official-facebook-pixel`).

## Lessons Learned

**Cache + static event_id = bad**: The original implementation generated `event_id` server-side during page rendering. With WordPress page caching enabled, all users got the same cached `event_id` — Facebook deduplicated all PageViews into one. The fix: generate IDs per-request via the REST API instead of during page render.

**Standard events > Custom events**: Facebook's ML algorithms optimize ad delivery significantly better with standard events (PageView, Lead, Contact) than custom ones. Use custom events only when no standard event fits.

**iOS 14+ matters**: Apple's privacy changes (ATT, ITP) shortened attribution windows and limited browser-side tracking. Server-side CAPI bypasses these browser restrictions entirely — another reason dual-tracking is essential.

**Event Match Quality**: The more user data you hash and send (email, phone, IP, user agent, fbc/fbp cookies), the higher your Event Match Quality score. Higher EMQ = better ad attribution. The `fbc` cookie (click ID from `fbclid` URL parameter) is especially important.

## GTM vs. Custom CAPI

This implementation does NOT use Google Tag Manager for Facebook event firing:
- GTM cannot coordinate event deduplication with server-side CAPI (no shared `event_id`)
- GTM server-side containers require a Node.js server (Google Cloud) — different infrastructure
- Custom implementation allows direct control over user data hashing, cookie encryption, and REST validation

GTM is still used alongside this for Google Analytics 4 and other tracking.

## Context

Built in 2021–2022 for a digital agency managing 13+ websites (primarily medical/dental sector). The implementation was later audited by an independent Facebook Ads specialist who confirmed correct event implementation with minor fixes (PageView caching issue on homepage, ViewContent firing inconsistency on some subpages).

The audit confirmed: *"Both standard events and CAPI are very well and correctly implemented in most cases. No significant errors, mostly minor cosmetic issues that can be quickly fixed. I also did not observe the use of incorrect standard events — the right events were assigned to the right actions."*

## Stats

- **16 PHP files**, ~1700 lines of code
- **9 tracked events** (6 standard + 3 custom)
- **Production-tested** — ran on live client sites with real Facebook Ad campaigns
- Event Match Quality score improved noticeably after deployment

## Tech

PHP, WordPress REST API, Facebook Business SDK, Facebook Conversion API, AES-128-CTR encryption, SHA-256 PII hashing

## License

GPL-2.0-or-later

## Author

**Patryk Chowratowicz** — [github.com/Zszywaczyk](https://github.com/Zszywaczyk)

Also contributed a bugfix to [LiteSpeed Cache](https://github.com/litespeedtech/lscache_wp) (5M+ active WP installs) — PHP 8+ fatal error, issue #938.
