<?php

namespace Drupal\nocache_errors;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Cache\CacheBackendInterface;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;

/**
 * Service for blocking IPs and CIDR ranges.
 */
class IpBlockingService {

  protected ConfigFactoryInterface $configFactory;
  protected CacheBackendInterface $cache;
  protected ClientInterface $httpClient;
  protected array $blockedIps = [];

  public function __construct(
    ConfigFactoryInterface $configFactory,
    CacheBackendInterface $cache,
    ClientInterface $httpClient
  ) {
    $this->configFactory = $configFactory;
    $this->cache = $cache;
    $this->httpClient = $httpClient;
  }

  /**
   * Check if an IP is blocked.
   *
   * @param string $ip
   *   The IP address to check.
   *
   * @return bool
   *   TRUE if the IP is blocked, FALSE otherwise.
   */
  public function isIpBlocked(string $ip): bool {
    $blockedIps = $this->getBlockedIps();

    foreach ($blockedIps as $entry) {
      if ($this->ipMatches($ip, $entry)) {
        return TRUE;
      }
    }

    return FALSE;
  }

  /**
   * Get the list of blocked IPs/CIDRs.
   *
   * @return array
   *   Array of blocked IP entries.
   */
  protected function getBlockedIps(): array {
    if (!empty($this->blockedIps)) {
      return $this->blockedIps;
    }

    $cacheId = 'nocache_errors.blocked_ips';

    // Try to get from cache
    if ($cache = $this->cache->get($cacheId)) {
      $this->blockedIps = $cache->data;
      return $this->blockedIps;
    }

    // Build the list from config
    $config = $this->configFactory->get('nocache_errors.settings');
    $ips = explode("\n", $config->get('blocked_ips') ?? '');

    // Clean and filter
    $this->blockedIps = array_values(array_filter(array_map('trim', $ips)));

    // Save to cache with tags for automatic invalidation
    $this->cache->set($cacheId, $this->blockedIps, CacheBackendInterface::CACHE_PERMANENT, ['config:nocache_errors.settings']);

    return $this->blockedIps;
  }

  /**
   * Check if an IP matches an entry (single IP or CIDR).
   *
   * @param string $ip
   *   The IP address to check.
   * @param string $entry
   *   The IP or CIDR range entry.
   *
   * @return bool
   *   TRUE if the IP matches the entry, FALSE otherwise.
   */
  protected function ipMatches(string $ip, string $entry): bool {
    if (empty($entry)) {
      return FALSE;
    }

    // Single IP address
    if (strpos($entry, '/') === FALSE) {
      return $ip === $entry;
    }

    // CIDR range
    return $this->isIpInCidr($ip, $entry);
  }

  /**
   * Check if an IP is within a CIDR range.
   *
   * @param string $ip
   *   The IP address to check.
   * @param string $cidr
   *   The CIDR range (e.g., 192.168.1.0/24).
   *
   * @return bool
   *   TRUE if the IP is within the CIDR range, FALSE otherwise.
   */
  protected function isIpInCidr(string $ip, string $cidr): bool {
    try {
      [$network, $mask] = explode('/', $cidr);

      // Handle IPv4
      if (filter_var($network, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
        $network = ip2long($network);
        $ip = ip2long($ip);

        if ($network === FALSE || $ip === FALSE) {
          return FALSE;
        }

        $mask = (int) $mask;
        $maskBits = -1 << (32 - $mask);
        $network &= $maskBits;
        $ip &= $maskBits;

        return $ip === $network;
      }

      // Handle IPv6
      if (filter_var($network, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
        return $this->isIpv6InCidr($ip, $network, (int) $mask);
      }

      return FALSE;
    }
    catch (\Exception $e) {
      return FALSE;
    }
  }

  /**
   * Check if an IPv6 address is within an IPv6 CIDR range.
   *
   * @param string $ip
   *   The IPv6 address to check.
   * @param string $network
   *   The IPv6 network address.
   * @param int $mask
   *   The CIDR mask.
   *
   * @return bool
   *   TRUE if the IP is within the CIDR range, FALSE otherwise.
   */
  protected function isIpv6InCidr(string $ip, string $network, int $mask): bool {
    $ipBin = inet_pton($ip);
    $networkBin = inet_pton($network);

    if ($ipBin === FALSE || $networkBin === FALSE) {
      return FALSE;
    }

    $maskBytes = (int) ($mask / 8);
    $maskBits = $mask % 8;

    $ipPrefix = substr($ipBin, 0, $maskBytes);
    $networkPrefix = substr($networkBin, 0, $maskBytes);

    if ($ipPrefix !== $networkPrefix) {
      return FALSE;
    }

    if ($maskBits > 0) {
      $ipByte = ord($ipBin[$maskBytes]);
      $networkByte = ord($networkBin[$maskBytes]);
      $maskByte = (0xff << (8 - $maskBits)) & 0xff;

      return ($ipByte & $maskByte) === ($networkByte & $maskByte);
    }

    return TRUE;
  }

  /**
   * Fetch IP list from URL.
   *
   * @param string $url
   *   The URL to fetch from.
   *
   * @return string|null
   *   The fetched content or NULL.
   */
  public function fetchIpListFromUrl(string $url): ?string {
    if (empty($url)) {
      return NULL;
    }

    try {
      $response = $this->httpClient->get($url, ['timeout' => 10]);
      $body = (string) $response->getBody();
      return $body !== '' ? $body : NULL;
    }
    catch (GuzzleException $e) {
      \Drupal::logger('nocache_errors')->error(t('IP list retrieval failed from @url: @message'), [
        '@url' => $url,
        '@message' => $e->getMessage(),
      ]);
      return NULL;
    }
    catch (\Exception $e) {
      \Drupal::logger('nocache_errors')->error(t('Unexpected error during IP list retrieval from @url: @message'), [
        '@url' => $url,
        '@message' => $e->getMessage(),
      ]);
      return NULL;
    }
  }

  /**
   * Merge two IP lists without duplicates.
   *
   * @param string $existing
   *   The existing IP list.
   * @param string $fetched
   *   The fetched IP list.
   *
   * @return string
   *   The merged IP list.
   */
  public function mergeIpLists(string $existing, string $fetched): string {
    $lines_existing = array_filter(array_map('trim', preg_split("/\r\n|\n|\r/", $existing)));
    $lines_fetched = array_filter(array_map('trim', preg_split("/\r\n|\n|\r/", $fetched)));

    $set = array_fill_keys($lines_existing, TRUE);
    foreach ($lines_fetched as $line) {
      if ($line === '' || isset($set[$line])) {
        continue;
      }
      $lines_existing[] = $line;
      $set[$line] = TRUE;
    }

    return implode("\n", array_filter($lines_existing));
  }

  /**
   * Clear the IP cache.
   */
  public function clearCache(): void {
    $this->cache->delete('nocache_errors.blocked_ips');
    $this->blockedIps = [];
  }

}
