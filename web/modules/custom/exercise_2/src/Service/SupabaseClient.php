<?php

namespace Drupal\exercise_2\Service;

use Drupal\Core\Config\ConfigFactoryInterface;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\RequestException;

/**
 * Service to interact with Supabase API.
 */
class SupabaseClient {

  /**
   * The HTTP client.
   *
   * @var \GuzzleHttp\ClientInterface
   */
  protected $httpClient;

  /**
   * The config factory.
   *
   * @var \Drupal\Core\Config\ConfigFactoryInterface
   */
  protected $configFactory;

  /**
   * Constructs a SupabaseClient object.
   *
   * @param \GuzzleHttp\ClientInterface $http_client
   *   The HTTP client.
   * @param \Drupal\Core\Config\ConfigFactoryInterface $config_factory
   *   The config factory.
   */
  public function __construct(
    ClientInterface $http_client,
    ConfigFactoryInterface $config_factory
  ) {
    $this->httpClient = $http_client;
    $this->configFactory = $config_factory;
  }

  /**
   * Insert data into a Supabase table.
   *
   * @param string $table
   *   The table name.
   * @param array $data
   *   The data to insert.
   *
   * @return array
   *   The response from Supabase.
   *
   * @throws \RuntimeException
   *   If the request fails. Error message prefixed with type:
   *   - CONFIG: Configuration error
   *   - NETWORK: Network/connection error
   *   - API: Supabase API error
   */
  public function insert(string $table, array $data): array {
    $config = $this->configFactory->get('exercise_2.settings');
    $url = $config->get('supabase.url');
    $key = $config->get('supabase.anon_key');

    if (empty($url) || empty($key)) {
      throw new \RuntimeException('CONFIG: Supabase URL or API key not configured');
    }

    $endpoint = rtrim($url, '/') . '/rest/v1/' . $table;

    try {
      $response = $this->httpClient->request('POST', $endpoint, [
        'headers' => [
          'apikey' => $key,
          'Authorization' => 'Bearer ' . $key,
          'Content-Type' => 'application/json',
          'Prefer' => 'return=representation',
        ],
        'json' => $data,
        'timeout' => 30,
      ]);

      $status_code = $response->getStatusCode();
      
      // Check for API-level errors (4xx, 5xx).
      if ($status_code >= 400) {
        throw new \RuntimeException('API: Supabase returned status ' . $status_code);
      }

      $body = (string) $response->getBody();
      return json_decode($body, TRUE) ?? [];
    }
    catch (RequestException $e) {
      // Network errors (connection, timeout, DNS, etc.).
      throw new \RuntimeException('NETWORK: ' . $e->getMessage());
    }
  }

  /**
   * Select data from a Supabase table.
   *
   * @param string $table
   *   The table name.
   * @param array $filters
   *   Optional filters (key => value pairs).
   *
   * @return array
   *   The response from Supabase.
   *
   * @throws \RuntimeException
   *   If the request fails. Error message prefixed with type:
   *   - CONFIG: Configuration error
   *   - NETWORK: Network/connection error
   *   - API: Supabase API error
   */
  public function select(string $table, array $filters = []): array {
    $config = $this->configFactory->get('exercise_2.settings');
    $url = $config->get('supabase.url');
    $key = $config->get('supabase.anon_key');

    if (empty($url) || empty($key)) {
      throw new \RuntimeException('CONFIG: Supabase URL or API key not configured');
    }

    $endpoint = rtrim($url, '/') . '/rest/v1/' . $table;

    // Build query parameters for filters.
    $query_params = [];
    
    // Extract 'order' parameter if present (special handling).
    $order = null;
    if (isset($filters['order'])) {
      $order = $filters['order'];
      unset($filters['order']);
    }
    
    // Process regular filters with 'eq.' prefix.
    foreach ($filters as $column => $value) {
      $query_params[$column] = 'eq.' . $value;
    }
    
    // Add order parameter without prefix.
    if ($order) {
      $query_params['order'] = $order;
    }

    try {
      $response = $this->httpClient->request('GET', $endpoint, [
        'headers' => [
          'apikey' => $key,
          'Authorization' => 'Bearer ' . $key,
        ],
        'query' => $query_params,
        'timeout' => 30,
      ]);

      $status_code = $response->getStatusCode();
      
      // Check for API-level errors (4xx, 5xx).
      if ($status_code >= 400) {
        throw new \RuntimeException('API: Supabase returned status ' . $status_code);
      }

      $body = (string) $response->getBody();
      return json_decode($body, TRUE) ?? [];
    }
    catch (RequestException $e) {
      // Network errors (connection, timeout, DNS, etc.).
      throw new \RuntimeException('NETWORK: ' . $e->getMessage());
    }
  }

}
