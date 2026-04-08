# No Cache Errors 🚫

A Drupal module to prevent error pages from being cached, block unwanted bots and IPs, and provide fully customizable 4xx/5xx error pages.

## Features ✨

*   **Error Cache Disablement** ⚡:
    *   Automatically disables page caching (internal and external) for all responses with a 4xx or 5xx HTTP status code.
    *   Optimized HTTP headers (`no-cache`, `no-store`, `must-revalidate`).
    *   Intelligent management via Drupal's KillSwitch for optimal performance.

*   **Bot Blocking** 🤖:
    *   Blocks unwanted bots and crawlers based on their `User-Agent`.
    *   Blocked bots receive a `403 Forbidden` response.
    *   Optimized caching of the bot list for increased performance.
    *   Detailed logging of access attempts with IP addresses.

*   **IP Blocking** 🔒:
    *   Blocks specific IP addresses and CIDR ranges.
    *   Supports both IPv4 and IPv6 addresses.
    *   Blocked IPs receive a `403 Forbidden` response.
    *   Automatic synchronization with external IP blocklists (e.g., Data-Shield IPv4 Blocklist).
    *   Optimized caching of the IP list for increased performance.
    *   Detailed logging of blocked access attempts with IP addresses.

*   **Fine-grained Cache Control** 🎯:
    *   **By URL** 🔗: Disables caching for specific URLs or URL patterns (regular expressions).
    *   **By Query Parameters** 🔍: Ignores certain query parameters (e.g., `utm_*`) when generating the cache key, thereby improving the cache hit ratio. You can choose to either **exclude** the listed parameters or **include only** the listed parameters in the cache key.

*   **Custom Error Pages** 🎨:
    *   Full control over the HTML rendering of error pages (4xx/5xx).
    *   Configurable titles and messages for each error code (401, 403, 404, 500, 503).
    *   Appearance customization: logo, logo size, colors (background, text, links), and fonts (via Google Fonts).
    *   Styles independent of the main theme for consistent display.

*   **Logging System** 📝:
    *   Unified format for all event types.
    *   Error logs: `[404] Unknown URL: /page`
    *   Bot logs: `[BOT] Robot blocked: UserAgent on /url (ip)`
    *   IP logs: `[IP_BLOCKED] IP blocked on: /url (ip)`
    *   Easy viewing via: `drush ws --type=nocache_errors`

*   **Flexible Configuration** ⚙️:
    *   Administration interface structured into sections.
    *   Each feature can be enabled or disabled independently.

## Why use this module? 🤔

Caching error pages can cause problems:
- A cached `404 Not Found` page can continue to be served even after the page has been created, and more importantly, it can excessively bloat the database (`cache_page`).
- A cached `500 Server Error` page can hide the resolution of a bug.

This module solves these problems by ensuring that errors are never cached. Furthermore, by blocking malicious bots and optimizing query caching, you protect and improve your server's performance. Finally, it offers complete aesthetic and functional control over the appearance of your error pages, enhancing the user experience even in case of a problem.

## Installation 🚀

1.  Place the module in your Drupal project's `web/modules/custom` folder.
2.  Enable the module via the administration interface (`/admin/modules`) or with Drush:
    ```bash
    ddev drush en nocache_errors -y
    ```
3.  Clear Drupal caches for services and hooks to be properly registered:
    ```bash
    ddev drush cr
    ```
4.  **Error Template Integration** 📄: For full customization, copy the `html--error-page.html.twig` file from the module (`modules/custom/nocache_errors/templates/`) to your theme's `templates` folder (e.g., `web/themes/custom/your_theme/templates/`).

## Configuration 🛠️

1.  Go to the configuration page: `Administration > Configuration > System > No Cache Errors settings` (or via the URL `/admin/config/system/nocache-errors`).

2.  **"General settings" Section** 🌐:
    *   Enable/disable error page cache disablement.

3.  **"Robot protection" Section** 🛡️:
    *   Enable/disable bot blocking.
    *   Add `User-Agent` strings to block (one per line).
    *   **Manual Bot List Import** 📥: Use the "Import from URL" button to manually fetch and merge a bot list from a specified URL into the current list.
    *   **Automatic Bot List Updates** 🔄:
        *   Specify a URL to fetch an external list of `User-Agent` strings.
        *   Enable automatic daily updates via cron.
        *   Configure the update frequency (in days).

4.  **"IP blocking" Section** 🔒:
    *   Enable/disable IP blocking.
    *   Add IP addresses and CIDR ranges to block (one per line).
    *   Supports IPv4 (e.g., `192.168.1.1` or `192.168.0.0/24`) and IPv6 (e.g., `2001:db8::1` or `2001:db8::/32`) formats.
    *   **Manual IP List Import** 📥: Use the "Import from URL" button to manually fetch and merge an IP blocklist from a specified URL into the current list.
    *   **Automatic IP List Updates** 🔄:
        *   Specify a URL to fetch an external list of blocked IPs/CIDR ranges (default: Data-Shield IPv4 Blocklist).
        *   Enable automatic daily updates via cron.
        *   Configure the update frequency (in days).
        *   Lists are merged intelligently to avoid duplicates while preserving manual additions.

5.  **"Cache Control" Section** 🎛️:
    *   **URL patterns** 📝: List regular expression patterns (one per line) for URLs whose caching should be disabled.
    *   **Query parameters** ❓: Enable and list query parameters to ignore when generating the cache key (e.g., `utm_source`, `gclid`).

6.  **"Appearance" Section** 🖼️:
    *   **Logo** 🖼️: Specify the logo path and size.
    *   **Fonts** 🅰️: Configure the Google Fonts URL and font name.
    *   **Colors** 🌈: Customize background, title, text, and link colors.

7.  **"Error messages" Section** 💬:
    *   For each error code (401, 403, 404, 500, 503), customize the displayed title and message.

---
