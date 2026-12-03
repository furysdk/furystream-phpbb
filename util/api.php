<?php
/**
 * FuryStream Video extension for phpBB.
 *
 * Small read-only API client. Never throws; every call returns
 * array('ok' => bool, 'data' => mixed, 'error' => string).
 *
 * @package furystream/video
 * @license MIT
 */

namespace furystream\video\util;

class api
{
	/** @var string */
	private $api_key;

	/** @var callable function (string $url, array $headers): array(int $status, string $body) */
	private $transport;

	/**
	 * @param string        $api_key   Optional key (fsk_...)
	 * @param callable|null $transport Replaceable for tests
	 */
	public function __construct($api_key = '', $transport = null)
	{
		$this->api_key = (string) $api_key;
		$this->transport = $transport ?: array(__CLASS__, 'http_get');
	}

	/**
	 * @param array $params q, status, sort, limit (1-100), cursor
	 * @return array
	 */
	public function list_files(array $params = array())
	{
		$query = array();
		foreach (array('q', 'status', 'sort', 'cursor') as $name)
		{
			if (isset($params[$name]) && $params[$name] !== '')
			{
				$query[$name] = (string) $params[$name];
			}
		}
		if (isset($params['limit']))
		{
			$query['limit'] = max(1, min(100, (int) $params['limit']));
		}

		return $this->get('/files', $query);
	}

	/**
	 * @param string $file_id
	 * @return array
	 */
	public function get_file($file_id)
	{
		if (!embed::is_valid_id($file_id))
		{
			return self::fail('Invalid file id.');
		}

		return $this->get('/files/' . rawurlencode($file_id));
	}

	/**
	 * @param string $path  Path under the API base, starting with "/"
	 * @param array  $query
	 * @return array
	 */
	public function get($path, array $query = array())
	{
		if ($this->api_key === '')
		{
			return self::fail('No API key is set.');
		}

		$url = embed::API_BASE . $path . ($query ? '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986) : '');
		$headers = array(
			'Accept: application/json',
			'Authorization: Bearer ' . $this->api_key,
		);

		try
		{
			$result = call_user_func($this->transport, $url, $headers);
		}
		catch (\Exception $e)
		{
			return self::fail('Could not reach FuryStream.');
		}

		if (!is_array($result) || count($result) < 2)
		{
			return self::fail('Could not reach FuryStream.');
		}

		$status = (int) $result[0];
		$decoded = json_decode((string) $result[1], true);

		if ($status < 200 || $status > 299)
		{
			$message = 'FuryStream answered with HTTP ' . $status . '.';
			if (is_array($decoded))
			{
				foreach (array('detail', 'title', 'error') as $field)
				{
					if (isset($decoded[$field]) && is_string($decoded[$field]) && $decoded[$field] !== '')
					{
						$message = $decoded[$field];
						break;
					}
				}
			}

			return self::fail($message);
		}

		if (!is_array($decoded))
		{
			return self::fail('FuryStream sent an answer that could not be read.');
		}

		return array('ok' => true, 'data' => $decoded, 'error' => '');
	}

	/**
	 * Default transport: cURL when present, otherwise a stream context.
	 * Only https, short timeouts, no redirects, certificate checks on.
	 *
	 * @param string $url
	 * @param array  $headers
	 * @return array array(int status, string body); status 0 on network failure
	 */
	public static function http_get($url, array $headers)
	{
		if (strpos($url, 'https://') !== 0)
		{
			return array(0, '');
		}

		if (function_exists('curl_init'))
		{
			$ch = curl_init($url);
			curl_setopt_array($ch, array(
				CURLOPT_RETURNTRANSFER => true,
				CURLOPT_HTTPHEADER => $headers,
				CURLOPT_CONNECTTIMEOUT => 5,
				CURLOPT_TIMEOUT => 10,
				CURLOPT_FOLLOWLOCATION => false,
				CURLOPT_SSL_VERIFYPEER => true,
				CURLOPT_SSL_VERIFYHOST => 2,
				CURLOPT_MAXFILESIZE => 2097152,
			));
			$body = curl_exec($ch);
			$status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
			curl_close($ch);

			return array($body === false ? 0 : $status, $body === false ? '' : $body);
		}

		$context = stream_context_create(array('http' => array(
			'method' => 'GET',
			'header' => implode("\r\n", $headers),
			'timeout' => 10,
			'ignore_errors' => true,
			'follow_location' => 0,
		), 'ssl' => array(
			'verify_peer' => true,
			'verify_peer_name' => true,
		)));
		$body = @file_get_contents($url, false, $context, 0, 2097152);
		$status = 0;
		if (isset($http_response_header[0]) && preg_match('#^HTTP/\S+\s+(\d{3})#', $http_response_header[0], $m))
		{
			$status = (int) $m[1];
		}

		return array($body === false ? 0 : $status, $body === false ? '' : $body);
	}

	/**
	 * @param string $message
	 * @return array
	 */
	private static function fail($message)
	{
		return array('ok' => false, 'data' => null, 'error' => $message);
	}
}
